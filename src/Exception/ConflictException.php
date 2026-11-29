<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 409: e.g. canceling a post that already went out. */
class ConflictException extends ApiException
{
}
