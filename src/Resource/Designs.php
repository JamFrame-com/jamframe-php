<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Exception\DesignJobFailedException;
use JamFrame\Exception\SdkException;
use JamFrame\Exception\WaitTimeoutException;
use JamFrame\RequestOptions;

/**
 * Templates: the workspace's own, and the template library.
 *
 * @phpstan-import-type Design from \JamFrame\Types
 * @phpstan-import-type DesignDetail from \JamFrame\Types
 * @phpstan-import-type DesignPage from \JamFrame\Types
 * @phpstan-import-type DesignPlace from \JamFrame\Types
 * @phpstan-import-type ListDesignsParams from \JamFrame\Types
 * @phpstan-import-type DesignGenerateRequest from \JamFrame\Types
 * @phpstan-import-type DesignGenerateJob from \JamFrame\Types
 * @phpstan-import-type DesignGenerateAccepted from \JamFrame\Types
 * @phpstan-import-type GeneratedDesign from \JamFrame\Types
 */
final class Designs extends Resource
{
    /**
     * `GET /designs`: one page, newest first. `source: 'library'` lists the
     * template library; `q` keeps the names containing it (ignoring case).
     *
     * `folder` keeps the designs in one folder of the app's Templates page, by
     * its name (ignoring case) or its id. It works only with the workspace's
     * own designs (`source` `library` is a `400`). A folder that doesn't exist
     * is a NotFoundException, whose message names the workspace's folders.
     *
     * @param ListDesignsParams $params
     * @return DesignPage
     */
    public function list(array $params = [], ?RequestOptions $options = null): array
    {
        $query = [
            'source' => $params['source'] ?? null,
            'q' => $params['q'] ?? null,
            'folder' => $params['folder'] ?? null,
            'cursor' => $params['cursor'] ?? null,
            'limit' => $params['limit'] ?? null,
        ];
        /** @var DesignPage */
        return $this->call('GET', '/designs', query: $query, options: $options);
    }

    /**
     * Every design across pages: `foreach ($client->designs->iterate(['source' => 'library']) as $design)`.
     *
     * @param ListDesignsParams $params
     * @return \Generator<int, Design>
     */
    public function iterate(array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, Design> */
        return self::paginate(fn (?string $cursor): array => $this->list(['cursor' => $cursor] + $params, $options), 'designs');
    }

    /**
     * `GET /designs/{id}`: a workspace or library template with its pages, parameters and saved sizes.
     *
     * @return DesignDetail
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var DesignDetail */
        return $this->call('GET', '/designs/' . self::enc($id), 'design', options: $options);
    }

    /**
     * `POST /designs/{id}/duplicate`: a copy of one of the workspace's
     * templates, or of a library template to start from. Without `$place` the
     * copy of "Poster" is named "Poster (copy)" and goes in the same folder.
     *
     * @param DesignPlace $place
     * @return DesignDetail
     */
    public function duplicate(string $id, array $place = [], ?RequestOptions $options = null): array
    {
        // The API refuses an empty object, so nothing to set means no body.
        $body = $place === [] ? null : $place;
        /** @var DesignDetail */
        return $this->call('POST', '/designs/' . self::enc($id) . '/duplicate', 'design', body: $body, idempotent: false, options: $options);
    }

    /**
     * `PATCH /designs/{id}`: a new name, another folder (`'folder' => null` for none), or both. What you leave out stays.
     *
     * @param DesignPlace $place
     * @return DesignDetail
     */
    public function update(string $id, array $place, ?RequestOptions $options = null): array
    {
        /** @var DesignDetail */
        return $this->call('PATCH', '/designs/' . self::enc($id), 'design', body: $place, idempotent: true, options: $options);
    }

    /**
     * `DELETE /designs/{id}`: deletes a template for good, with its version
     * history, its public form and its dynamic URL. Renders it made stay.
     * Workflows and scheduled posts that use it fail from then on.
     */
    public function delete(string $id, ?RequestOptions $options = null): void
    {
        $this->call('DELETE', '/designs/' . self::enc($id), options: $options);
    }

    /**
     * `POST /designs/generate`: the design agent designs a new template from a
     * description and saves it in the workspace (brand kit applied, parameter
     * keys set). The API waits about 25 s; if the design takes longer, this
     * method polls the job, so you always get the design. Costs 10 to 30 AI
     * credits, refunded when it fails (DesignJobFailedException).
     *
     * @param DesignGenerateRequest $params `async` and `webhookUrl` are ignored (use generateAsync()).
     * @param float $waitTimeout Seconds to keep polling past the API's wait (default 600).
     * @return DesignGenerateJob&array{status: 'succeeded', design: GeneratedDesign}
     * @throws DesignJobFailedException
     * @throws WaitTimeoutException
     */
    public function generate(array $params, float $waitTimeout = 600.0, float $pollInterval = 1.0, ?RequestOptions $options = null): array
    {
        unset($params['async'], $params['webhookUrl']);
        /** @var DesignGenerateJob $job */
        $job = $this->call('POST', '/designs/generate', 'data', body: $params, idempotent: false, options: $options);
        if ($job['status'] === 'failed') {
            throw new DesignJobFailedException($job);
        }
        if ($job['status'] === 'succeeded' && isset($job['design'])) {
            return $job;
        }
        return $this->client->designJobs->wait($job['jobId'], $waitTimeout, $pollInterval, null, $options);
    }

    /**
     * `POST /designs/generate` with `"async": true`: starts the generation and
     * returns its job id at once. Poll it with `designJobs->wait()`, or pass a
     * `webhookUrl` to be called when it ends.
     *
     * @param DesignGenerateRequest $params
     * @return DesignGenerateAccepted
     */
    public function generateAsync(array $params, ?RequestOptions $options = null): array
    {
        $params['async'] = true;
        $data = $this->call('POST', '/designs/generate', 'data', body: $params, idempotent: false, options: $options);
        if (!is_array($data) || !isset($data['jobId']) || !is_string($data['jobId'])) {
            throw new SdkException('Expected a design job (202)');
        }
        return ['jobId' => $data['jobId'], 'status' => 'running'];
    }
}
