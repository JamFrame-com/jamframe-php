<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Exception\SdkException;
use JamFrame\Http\Multipart;
use JamFrame\RequestOptions;
use JamFrame\Upload;

/**
 * AI calls that aren't renders. They spend AI credits, refunded when a call fails.
 *
 * @phpstan-import-type AiStatus from \JamFrame\Types
 * @phpstan-import-type RemoveBackgroundInput from \JamFrame\Types
 * @phpstan-import-type BackgroundRemoval from \JamFrame\Types
 * @phpstan-import-type TranscribeInput from \JamFrame\Types
 * @phpstan-import-type Transcription from \JamFrame\Types
 */
final class Ai extends Resource
{
    /**
     * `GET /ai/status`: whether AI runs, the price list and the organization's AI credits. Free.
     *
     * @return AiStatus
     */
    public function status(?RequestOptions $options = null): array
    {
        /** @var AiStatus */
        return $this->call('GET', '/ai/status', options: $options);
    }

    /**
     * `POST /images/remove-background`: cuts the subject out of a picture (a
     * `url`, or a `file` to upload) and stores a transparent PNG in the brand
     * library; `url` in the answer is ready for an image parameter. 1 AI credit.
     *
     * @param RemoveBackgroundInput $input
     * @return BackgroundRemoval
     */
    public function removeBackground(array $input, ?RequestOptions $options = null): array
    {
        /** @var BackgroundRemoval */
        return $this->send('/images/remove-background', $input, $options);
    }

    /**
     * `POST /ai/transcribe`: the speech in an audio file or a video's sound as
     * subtitle cues, SRT and WebVTT. Pass `cues` as `modifications['subtitles']`
     * in an MP4 render. 1 AI credit per minute of audio.
     *
     * @param TranscribeInput $input
     * @return Transcription
     */
    public function transcribe(array $input, ?RequestOptions $options = null): array
    {
        /** @var Transcription */
        return $this->send('/ai/transcribe', $input, $options);
    }

    /**
     * A JSON body with `url`, or a multipart upload of `file` with the other fields.
     *
     * @param array<string, mixed> $input
     */
    private function send(string $path, array $input, ?RequestOptions $options): mixed
    {
        $file = $input['file'] ?? null;
        $filename = isset($input['filename']) && is_string($input['filename']) ? $input['filename'] : null;
        unset($input['file'], $input['filename']);
        if ($file === null) {
            if (!isset($input['url'])) {
                throw new SdkException('Pass a url or a file');
            }
            return $this->client->request('POST', $path, body: $input, idempotent: false, options: $options)->data;
        }
        unset($input['url']);
        $fields = [];
        foreach ($input as $key => $value) {
            if ($value === null) {
                continue;
            }
            $fields[$key] = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                is_scalar($value) => (string) $value,
                default => throw new SdkException($key . ' must be a string, a number or a boolean'),
            };
        }
        $multipart = new Multipart(Upload::from($file, $filename), $fields);
        return $this->client->request('POST', $path, idempotent: false, options: $options, multipart: $multipart)->data;
    }
}
