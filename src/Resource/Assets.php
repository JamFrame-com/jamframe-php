<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * The brand library: the workspace's logos, pictures, videos, audio, fonts and colors.
 *
 * @phpstan-import-type BrandAsset from \JamFrame\Types
 * @phpstan-import-type BrandAssetPage from \JamFrame\Types
 * @phpstan-import-type ListAssetsParams from \JamFrame\Types
 * @phpstan-import-type UploadAssetInput from \JamFrame\Types
 * @phpstan-import-type ColorAssetInput from \JamFrame\Types
 * @phpstan-import-type AssetUpdateInput from \JamFrame\Types
 */
final class Assets extends Resource
{
    /**
     * `GET /assets`: one page, newest first.
     *
     * @param ListAssetsParams $params
     * @return BrandAssetPage
     */
    public function list(array $params = [], ?RequestOptions $options = null): array
    {
        $query = [
            'kind' => $params['kind'] ?? null,
            'tag' => $params['tag'] ?? null,
            'q' => $params['q'] ?? null,
            'cursor' => $params['cursor'] ?? null,
            'limit' => $params['limit'] ?? null,
        ];
        /** @var BrandAssetPage */
        return $this->call('GET', '/assets', query: $query, options: $options);
    }

    /**
     * Every asset across pages: `foreach ($client->assets->iterate(['kind' => 'image', 'tag' => 'logo']) as $asset)`.
     *
     * @param ListAssetsParams $params
     * @return \Generator<int, BrandAsset>
     */
    public function iterate(array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, BrandAsset> */
        return self::paginate(fn (?string $cursor): array => $this->list(['cursor' => $cursor] + $params, $options), 'assets');
    }

    /**
     * `GET /assets/{id}`.
     *
     * @return BrandAsset
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var BrandAsset */
        return $this->call('GET', '/assets/' . self::enc($id), 'asset', options: $options);
    }

    /**
     * `POST /assets/upload`: adds a file, from its public `url` or a `file` to
     * upload. The answer's `url` is ready for an image, video or audio
     * parameter, and a font's `family` for `<key>.fontFamily`. At most 120
     * uploads per 10 minutes for each workspace.
     *
     * @param UploadAssetInput $input
     * @return BrandAsset
     */
    public function upload(array $input, ?RequestOptions $options = null): array
    {
        if (isset($input['file'], $input['tags'])) {
            // A form field is text: the API splits it at the commas.
            $input['tags'] = implode(',', $input['tags']);
        }
        $data = $this->sendMedia('/assets/upload', $input, $options);
        /** @var BrandAsset */
        return is_array($data) ? ($data['asset'] ?? null) : null;
    }

    /**
     * `POST /assets/colors`: adds a named color. The editor offers it wherever a color is picked.
     *
     * @param ColorAssetInput $input
     * @return BrandAsset
     */
    public function createColor(array $input, ?RequestOptions $options = null): array
    {
        /** @var BrandAsset */
        return $this->call('POST', '/assets/colors', 'asset', body: $input, idempotent: false, options: $options);
    }

    /**
     * `PATCH /assets/{id}`: a new name, other tags (the whole list), or a color's `hex`.
     *
     * @param AssetUpdateInput $input
     * @return BrandAsset
     */
    public function update(string $id, array $input, ?RequestOptions $options = null): array
    {
        /** @var BrandAsset */
        return $this->call('PATCH', '/assets/' . self::enc($id), 'asset', body: $input, idempotent: true, options: $options);
    }

    /**
     * `DELETE /assets/{id}`: deletes the asset and its stored file for good.
     * Templates that use the file show an empty place where it was.
     */
    public function delete(string $id, ?RequestOptions $options = null): void
    {
        $this->call('DELETE', '/assets/' . self::enc($id), options: $options);
    }
}
