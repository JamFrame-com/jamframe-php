<?php

declare(strict_types=1);

namespace JamFrame;

/**
 * Every brand-specific string in the SDK. A rename changes this file, `name`
 * in composer.json, the namespace and the README, nothing else.
 */
final class Brand
{
    /** Product name, used in messages. */
    public const NAME = 'JamFrame';
    /** Production API origin. The client appends `/v1`. */
    public const DEFAULT_BASE_URL = 'https://api.jamframe.com';
    /** Environment variable read when `apiKey` isn't passed. */
    public const API_KEY_ENV = 'JAMFRAME_API_KEY';
    /** Environment variable read when `baseUrl` isn't passed. */
    public const BASE_URL_ENV = 'JAMFRAME_BASE_URL';
    /** Environment variables that switch the live smoke test on. */
    public const SMOKE_API_KEY_ENV = 'JAMFRAME_SMOKE_API_KEY';
    public const SMOKE_BASE_URL_ENV = 'JAMFRAME_SMOKE_BASE_URL';
    /** First token of the User-Agent header: `<prefix>/<version>`. */
    public const USER_AGENT_PREFIX = 'jamframe-php';

    private function __construct()
    {
    }
}
