<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 402: not enough credits (`QUOTA_EXCEEDED`, `WORKSPACE_QUOTA_EXCEEDED`, `AI_CREDITS_EXCEEDED`) or a plan limit (`PLAN_LIMIT_EXCEEDED`, `WEBHOOK_LIMIT_REACHED`). */
class PaymentRequiredException extends ApiException
{
}
