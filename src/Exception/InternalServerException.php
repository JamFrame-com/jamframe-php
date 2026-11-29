<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 5xx: the server failed, or a feature is off (`503 AI_UNAVAILABLE`, `VIDEO_UNAVAILABLE`). A failed render or AI call charges nothing. */
class InternalServerException extends ApiException
{
}
