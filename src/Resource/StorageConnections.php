<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * Storage connections: your own S3 or R2 buckets, Azure Blob Storage
 * containers and Google Drive folders, for `response.storage`. They are
 * added on the app's Storage page; the API only reads them (no secrets).
 *
 * @phpstan-import-type StorageConnection from \JamFrame\Types
 */
final class StorageConnections extends Resource
{
    /**
     * `GET /storage-connections`: every storage connection in the workspace.
     *
     * @return list<StorageConnection>
     */
    public function list(?RequestOptions $options = null): array
    {
        /** @var list<StorageConnection> */
        return $this->call('GET', '/storage-connections', 'connections', options: $options);
    }

    /**
     * `GET /storage-connections/{id}`.
     *
     * @return StorageConnection
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var StorageConnection */
        return $this->call('GET', '/storage-connections/' . self::enc($id), 'connection', options: $options);
    }
}
