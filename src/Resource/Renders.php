<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * The render log.
 *
 * @phpstan-import-type RenderItem from \JamFrame\Types
 * @phpstan-import-type RenderPage from \JamFrame\Types
 * @phpstan-import-type ListRendersParams from \JamFrame\Types
 */
final class Renders extends Resource
{
    /**
     * `GET /renders`: one page, newest first, with this period's credit `totals`.
     *
     * @param ListRendersParams $params
     * @return RenderPage
     */
    public function list(array $params = [], ?RequestOptions $options = null): array
    {
        $query = [
            'status' => $params['status'] ?? null,
            'designId' => $params['designId'] ?? null,
            'cursor' => $params['cursor'] ?? null,
            'limit' => $params['limit'] ?? null,
        ];
        /** @var RenderPage */
        return $this->call('GET', '/renders', query: $query, options: $options);
    }

    /**
     * Every render across pages.
     *
     * @param ListRendersParams $params
     * @return \Generator<int, RenderItem>
     */
    public function iterate(array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, RenderItem> */
        return self::paginate(fn (?string $cursor): array => $this->list(['cursor' => $cursor] + $params, $options), 'renders');
    }

    /**
     * `GET /renders/{id}`: one render (a `renderId` from a render or a job's result), as the log lists it.
     *
     * @return RenderItem
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var RenderItem */
        return $this->call('GET', '/renders/' . self::enc($id), 'render', options: $options);
    }

    /**
     * `DELETE /renders/{id}/files`: delete the render's stored files now. The
     * render stays in the log, with `filesDeleted` true and no `outputs`.
     *
     * @return RenderItem
     */
    public function deleteFiles(string $id, ?RequestOptions $options = null): array
    {
        /** @var RenderItem */
        return $this->call('DELETE', '/renders/' . self::enc($id) . '/files', 'render', options: $options);
    }
}
