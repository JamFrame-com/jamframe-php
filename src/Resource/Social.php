<?php

declare(strict_types=1);

namespace JamFrame\Resource;

use JamFrame\Client;

/** Social accounts, posts and analytics. */
final class Social
{
    public readonly SocialAccounts $accounts;
    public readonly SocialPosts $posts;
    public readonly SocialAnalytics $analytics;

    public function __construct(Client $client)
    {
        $this->accounts = new SocialAccounts($client);
        $this->posts = new SocialPosts($client);
        $this->analytics = new SocialAnalytics($client);
    }
}
