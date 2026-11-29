<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** The request took longer than its timeout. */
class ApiTimeoutException extends ApiConnectionException
{
}
