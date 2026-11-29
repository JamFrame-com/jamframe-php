<?php

declare(strict_types=1);

namespace JamFrame\Exception;

/** 422: a media or subtitle URL could not be loaded, or the AI refused or could not process the input (`AI_CONTENT_REFUSED`, `AI_BAD_REQUEST`). No credits were charged. */
class UnprocessableEntityException extends ApiException
{
}
