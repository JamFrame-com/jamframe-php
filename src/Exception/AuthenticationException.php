<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 401: missing, invalid, expired or revoked API key. */
class AuthenticationException extends ApiException
{
}
