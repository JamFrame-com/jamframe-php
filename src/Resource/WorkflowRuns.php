<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Exception\WaitTimeoutException;
use JamFrame\RequestOptions;

/**
 * A workflow's runs.
 *
 * @phpstan-import-type PageParams from \JamFrame\Types
 * @phpstan-import-type WorkflowRun from \JamFrame\Types
 * @phpstan-import-type WorkflowRunPage from \JamFrame\Types
 * @phpstan-import-type WorkflowRunWithRows from \JamFrame\Types
 */
final class WorkflowRuns extends Resource
{
    private const FINAL_STATUSES = ['succeeded', 'partial', 'failed', 'canceled'];

    /**
     * `GET /workflows/{id}/runs`: one page, newest first.
     *
     * @param PageParams $params
     * @return WorkflowRunPage
     */
    public function list(string $workflowId, array $params = [], ?RequestOptions $options = null): array
    {
        $query = ['cursor' => $params['cursor'] ?? null, 'limit' => $params['limit'] ?? null];
        /** @var WorkflowRunPage */
        return $this->call('GET', '/workflows/' . self::enc($workflowId) . '/runs', query: $query, options: $options);
    }

    /**
     * Every run across pages.
     *
     * @param PageParams $params
     * @return \Generator<int, WorkflowRun>
     */
    public function iterate(string $workflowId, array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, WorkflowRun> */
        return self::paginate(fn (?string $cursor): array => $this->list($workflowId, ['cursor' => $cursor] + $params, $options), 'runs');
    }

    /**
     * `GET /workflows/{id}/runs/{runId}`: the run with each row's result (at most 1,000 rows).
     *
     * @return WorkflowRunWithRows
     */
    public function get(string $workflowId, string $runId, ?RequestOptions $options = null): array
    {
        /** @var WorkflowRunWithRows */
        return $this->call('GET', '/workflows/' . self::enc($workflowId) . '/runs/' . self::enc($runId), 'run', options: $options);
    }

    /**
     * `POST …/runs/{runId}/cancel`: rows not started yet are skipped. A finished run is a ConflictException.
     *
     * @return WorkflowRun
     */
    public function cancel(string $workflowId, string $runId, ?RequestOptions $options = null): array
    {
        /** @var WorkflowRun */
        return $this->call('POST', '/workflows/' . self::enc($workflowId) . '/runs/' . self::enc($runId) . '/cancel', 'run', idempotent: false, options: $options);
    }

    /**
     * Polls a run until it ends (`succeeded`, `partial`, `failed` or
     * `canceled`) and returns it; it doesn't throw for a failed run. Throws
     * WaitTimeoutException after `$timeout` seconds.
     *
     * @param (callable(WorkflowRunWithRows): void)|null $onProgress
     * @return WorkflowRunWithRows
     * @throws WaitTimeoutException
     */
    public function wait(
        string $workflowId,
        string $runId,
        float $timeout = 600.0,
        float $pollInterval = 1.0,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        $pollOptions = new RequestOptions(maxRetries: $options?->maxRetries);
        return $this->client->poll(
            $runId,
            'Workflow run',
            fn (): array => $this->get($workflowId, $runId, $pollOptions),
            static fn (array $run): bool => in_array($run['status'], self::FINAL_STATUSES, true),
            $timeout,
            $pollInterval,
            $onProgress,
        );
    }
}
