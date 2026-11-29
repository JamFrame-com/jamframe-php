<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** The request never got an answer (DNS, refused connection, reset…). */
class ApiConnectionException extends SdkException
{
}
