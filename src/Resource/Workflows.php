<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Client;
use JamFrame\Exception\WaitTimeoutException;
use JamFrame\RequestOptions;

/**
 * Workflows: rows from a sheet, a file, Airtable, Notion or a webhook, each
 * rendered with a template and delivered. Build them in the app or here.
 *
 * @phpstan-import-type Workflow from \JamFrame\Types
 * @phpstan-import-type WorkflowCreateInput from \JamFrame\Types
 * @phpstan-import-type WorkflowUpdateInput from \JamFrame\Types
 * @phpstan-import-type WorkflowRunRequest from \JamFrame\Types
 * @phpstan-import-type WorkflowRun from \JamFrame\Types
 * @phpstan-import-type WorkflowRunWithRows from \JamFrame\Types
 */
final class Workflows extends Resource
{
    public readonly WorkflowRuns $runs;

    public function __construct(Client $client)
    {
        parent::__construct($client);
        $this->runs = new WorkflowRuns($client);
    }

    /**
     * `GET /workflows`: most recently changed first (at most 200).
     *
     * @return list<Workflow>
     */
    public function list(?RequestOptions $options = null): array
    {
        /** @var list<Workflow> */
        return $this->call('GET', '/workflows', 'workflows', options: $options);
    }

    /**
     * `GET /workflows/{id}`.
     *
     * @return Workflow
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var Workflow */
        return $this->call('GET', '/workflows/' . self::enc($id), 'workflow', options: $options);
    }

    /**
     * `POST /workflows`: a draft from a `definition`, from an Explore
     * `starter`, or a blank draft. What it still needs before it can run is
     * in `problems`.
     *
     * @param WorkflowCreateInput $input
     * @return Workflow
     */
    public function create(array $input = [], ?RequestOptions $options = null): array
    {
        /** @var Workflow */
        return $this->call('POST', '/workflows', 'workflow', body: $input, idempotent: false, options: $options);
    }

    /**
     * `PATCH /workflows/{id}`: the fields sent replace the old ones. `status: 'active'` needs a complete definition.
     *
     * @param WorkflowUpdateInput $input
     * @return Workflow
     */
    public function update(string $id, array $input, ?RequestOptions $options = null): array
    {
        /** @var Workflow */
        return $this->call('PATCH', '/workflows/' . self::enc($id), 'workflow', body: $input, idempotent: true, options: $options);
    }

    /** `DELETE /workflows/{id}`: the workflow and its run history. Renders and posts it made stay. */
    public function delete(string $id, ?RequestOptions $options = null): void
    {
        $this->call('DELETE', '/workflows/' . self::enc($id), options: $options);
    }

    /**
     * `POST /workflows/{id}/run`: queues a run now (drafts included) and
     * returns it. Each row costs render credits. `maxRows` makes a test run.
     *
     * @param WorkflowRunRequest $params
     * @return WorkflowRun
     */
    public function run(string $id, array $params = [], ?RequestOptions $options = null): array
    {
        /** @var WorkflowRun */
        return $this->call('POST', '/workflows/' . self::enc($id) . '/run', 'run', body: $params, idempotent: false, options: $options);
    }

    /**
     * Queues a run and polls it until it ends; returns it with each row's
     * result. Check `status`: a failed run doesn't throw.
     *
     * @param WorkflowRunRequest $params
     * @param (callable(WorkflowRunWithRows): void)|null $onProgress
     * @return WorkflowRunWithRows
     * @throws WaitTimeoutException
     */
    public function runAndWait(
        string $id,
        array $params = [],
        float $timeout = 600.0,
        float $pollInterval = 1.0,
        ?callable $onProgress = null,
        ?RequestOptions $options = null,
    ): array {
        $run = $this->run($id, $params, $options);
        return $this->runs->wait($id, $run['id'], $timeout, $pollInterval, $onProgress, $options);
    }

    /** `POST /workflows/{id}/webhook-token`: a new incoming webhook URL. The old one stops working at once. */
    public function rotateWebhookUrl(string $id, ?RequestOptions $options = null): string
    {
        $url = $this->call('POST', '/workflows/' . self::enc($id) . '/webhook-token', 'webhookUrl', idempotent: false, options: $options);
        return is_string($url) ? $url : '';
    }
}
