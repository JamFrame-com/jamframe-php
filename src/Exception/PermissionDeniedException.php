<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 403: the organization is on hold (`ORG_ON_HOLD`) or suspended (`ORG_SUSPENDED`). */
class PermissionDeniedException extends ApiException
{
}
