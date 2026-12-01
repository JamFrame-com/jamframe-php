<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Exception\RenderJobCanceledException;
use JamFrame\Exception\RenderJobFailedException;
use JamFrame\Exception\SdkException;
use JamFrame\Exception\WaitTimeoutException;
use JamFrame\RequestOptions;

/**
 * Render jobs: videos and `async` renders.
 *
 * @phpstan-import-type RenderJob from \JamFrame\Types
 * @phpstan-import-type RenderJobPage from \JamFrame\Types
 * @phpstan-import-type ListRenderJobsParams from \JamFrame\Types
 * @phpstan-import-type SucceededRenderJob from \JamFrame\Types
 */
final class RenderJobs extends Resource
{
    /**
     * `GET /render-jobs/{id}`.
     *
     * @return RenderJob
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var RenderJob */
        return $this->call('GET', '/render-jobs/' . self::enc($id), 'job', options: $options);
    }

    /**
     * `GET /render-jobs`: one page of the workspace's render jobs, newest first.
     *
     * @param ListRenderJobsParams $params
     * @return RenderJobPage
     */
    public function list(array $params = [], ?RequestOptions $options = null): array
    {
        $query = [
            'status' => $params['status'] ?? null,
            'cursor' => $params['cursor'] ?? null,
            'limit' => $params['limit'] ?? null,
        ];
        /** @var RenderJobPage */
        return $this->call('GET', '/render-jobs', query: $query, options: $options);
    }

    /**
     * Every render job across pages.
     *
     * @param ListRenderJobsParams $params
     * @return \Generator<int, RenderJob>
     */
    public function iterate(array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, RenderJob> */
        return self::paginate(fn (?string $cursor): array => $this->list(['cursor' => $cursor] + $params, $options), 'jobs');
    }

    /**
     * `POST /render-jobs/{id}/cancel`: cancels a job that is still `queued`
     * and returns it, now `canceled`. Nothing is rendered or charged. A job
     * that already started or ended is a ConflictException.
     *
     * @return RenderJob
     */
    public function cancel(string $id, ?RequestOptions $options = null): array
    {
        /** @var RenderJob */
        return $this->call('POST', '/render-jobs/' . self::enc($id) . '/cancel', 'job', idempotent: false, options: $options);
    }

    /**
     * Polls a job while it is `queued` or `running`: first after
     * `$pollInterval` seconds, then ×1.5 each time, at most 5 s apart.
     * Returns it when it succeeds. Throws RenderJobFailedException when it
     * fails, RenderJobCanceledException when it was canceled,
     * WaitTimeoutException after `$timeout` seconds, and SdkException for a
     * status this version doesn't know.
     *
     * @param (callable(RenderJob): void)|null $onProgress
     * @return SucceededRenderJob
     * @throws RenderJobFailedException
     * @throws RenderJobCanceledException
     * @throws WaitTimeoutException
     */
    public function wait(
        string $id,
        float $timeout = 600.0,
        float $pollInterval = 1.0,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        $pollOptions = new RequestOptions(maxRetries: $options?->maxRetries);
        /** @var SucceededRenderJob */
        return $this->client->poll(
            $id,
            'Render job',
            fn (): array => $this->get($id, $pollOptions),
            static fn (array $job): bool => self::isDone($job),
            $timeout,
            $pollInterval,
            $onProgress,
        );
    }

    /**
     * False while the job is `queued` or `running`, true once it succeeded.
     * Every other status ends the wait with an exception, so a status added
     * to the API later can't keep it polling until its timeout.
     *
     * @param RenderJob $job
     */
    private static function isDone(array $job): bool
    {
        /** @var string $status The API may send a status this version doesn't know. */
        $status = $job['status'];
        switch ($status) {
            case 'queued':
            case 'running':
                return false;
            case 'succeeded':
                if ($job['result'] === null) {
                    throw new SdkException(sprintf('Render job %s succeeded without a result', $job['id']));
                }
                return true;
            case 'failed':
                throw new RenderJobFailedException($job);
            case 'canceled':
                throw new RenderJobCanceledException($job);
            default:
                throw new SdkException(sprintf('Render job %s has an unknown status: "%s". A newer version of this SDK may know it.', $job['id'], $status));
        }
    }
}
