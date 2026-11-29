<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 400: an invalid request (`VALIDATION_ERROR`, `INVALID_REQUEST`, `WEBHOOK_URL_INVALID`). */
class BadRequestException extends ApiException
{
}
