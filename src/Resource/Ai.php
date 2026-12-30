<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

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
        return $this->sendMedia('/images/remove-background', $input, $options);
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
        return $this->sendMedia('/ai/transcribe', $input, $options);
    }
}
