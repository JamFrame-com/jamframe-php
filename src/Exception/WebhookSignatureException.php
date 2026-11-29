<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** A webhook delivery's signature didn't verify (or its body isn't an event). */
class WebhookSignatureException extends SdkException
{
}
