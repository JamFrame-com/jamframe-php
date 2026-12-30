<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * Social posts: render and post, now, scheduled, or as a draft.
 *
 * @phpstan-import-type SocialPost from \JamFrame\Types
 * @phpstan-import-type SocialPostInput from \JamFrame\Types
 * @phpstan-import-type SocialPostCreated from \JamFrame\Types
 * @phpstan-import-type SocialPostUpdated from \JamFrame\Types
 * @phpstan-import-type SocialPostPage from \JamFrame\Types
 * @phpstan-import-type ListSocialPostsParams from \JamFrame\Types
 */
final class SocialPosts extends Resource
{
    /**
     * `POST /social/posts`. Every account is checked first; if any can't take
     * the post, nothing is created and a BadRequestException lists the
     * problems in `detail['targets']`. Publishing then runs in the background.
     *
     * @param SocialPostInput $input
     * @return SocialPostCreated
     */
    public function create(array $input, ?RequestOptions $options = null): array
    {
        /** @var SocialPostCreated */
        return $this->call('POST', '/social/posts', body: $input, idempotent: false, options: $options);
    }

    /**
     * `GET /social/posts`: one page, newest first.
     *
     * @param ListSocialPostsParams $params
     * @return SocialPostPage
     */
    public function list(array $params = [], ?RequestOptions $options = null): array
    {
        $query = [
            'status' => $params['status'] ?? null,
            'cursor' => $params['cursor'] ?? null,
            'limit' => $params['limit'] ?? null,
        ];
        /** @var SocialPostPage */
        return $this->call('GET', '/social/posts', query: $query, options: $options);
    }

    /**
     * Every post across pages.
     *
     * @param ListSocialPostsParams $params
     * @return \Generator<int, SocialPost>
     */
    public function iterate(array $params = [], ?RequestOptions $options = null): \Generator
    {
        unset($params['cursor']);
        /** @var \Generator<int, SocialPost> */
        return self::paginate(fn (?string $cursor): array => $this->list(['cursor' => $cursor] + $params, $options), 'posts');
    }

    /**
     * `GET /social/posts/{id}`: each account's status, permalink and error.
     *
     * @return SocialPost
     */
    public function get(string $id, ?RequestOptions $options = null): array
    {
        /** @var SocialPost */
        return $this->call('GET', '/social/posts/' . self::enc($id), 'post', options: $options);
    }

    /**
     * `PATCH /social/posts/{id}`: changes a scheduled post or a draft. What
     * you leave out stays; `accounts`, `captions` and `options` each replace
     * the old ones. `'scheduledAt' => null` takes the time off, so a scheduled
     * post goes out now. `modifications` need their `templateId` with them. A
     * post that has started or ended is a ConflictException.
     *
     * @param SocialPostInput $input
     * @return SocialPostUpdated
     */
    public function update(string $id, array $input, ?RequestOptions $options = null): array
    {
        /** @var SocialPostUpdated */
        return $this->call('PATCH', '/social/posts/' . self::enc($id), body: $input, idempotent: false, options: $options);
    }

    /**
     * `POST /social/posts/{id}/cancel`: cancels what hasn't gone out.
     *
     * @return SocialPost
     */
    public function cancel(string $id, ?RequestOptions $options = null): array
    {
        /** @var SocialPost */
        return $this->call('POST', '/social/posts/' . self::enc($id) . '/cancel', 'post', idempotent: false, options: $options);
    }

    /**
     * `POST /social/posts/{id}/retry`: queues the failed accounts again (or one, by `$targetId`).
     *
     * @return SocialPost
     */
    public function retry(string $id, ?string $targetId = null, ?RequestOptions $options = null): array
    {
        $body = $targetId !== null && $targetId !== '' ? ['targetId' => $targetId] : [];
        /** @var SocialPost */
        return $this->call('POST', '/social/posts/' . self::enc($id) . '/retry', 'post', body: $body, idempotent: false, options: $options);
    }
}
