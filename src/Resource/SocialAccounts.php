<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\RequestOptions;

/**
 * Connected social accounts (connected in the app).
 *
 * @phpstan-import-type SocialAccount from \JamFrame\Types
 */
final class SocialAccounts extends Resource
{
    /**
     * `GET /social/accounts`.
     *
     * @return list<SocialAccount>
     */
    public function list(?RequestOptions $options = null): array
    {
        /** @var list<SocialAccount> */
        return $this->call('GET', '/social/accounts', 'accounts', options: $options);
    }
}
