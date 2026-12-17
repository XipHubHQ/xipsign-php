<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use XipHub\XipSign\Sdk\Model\ApiError;

/**
 * What scripts/generate.sh adds to ApiException, which a call throws where it fails.
 *
 * @internal
 */
trait Refuses
{
    /**
     * The API's refusal this error carries, whose error's code is the one to branch on; null where
     * it carries none, as where no answer came.
     */
    public function getRefusal(): ?ApiError
    {
        $body = $this->getResponseBody();

        return is_string($body) ? self::refusalIn($body) : null;
    }

    /**
     * The API's refusal a body reads as, by its schema, or null.
     *
     * @internal
     */
    public static function refusalIn(#[\SensitiveParameter] string $body): ?ApiError
    {
        $refusal = Answer::read($body, ApiError::class);

        return $refusal instanceof ApiError ? $refusal : null;
    }
}
