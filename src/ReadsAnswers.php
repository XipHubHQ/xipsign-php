<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * How the generated API reads a successful answer, in the generator's own place, which
 * scripts/generate.sh cuts: its reader puts the whole answer in what it throws.
 *
 * @internal
 */
trait ReadsAnswers
{
    private function handleResponseWithDataType(
        string $dataType,
        RequestInterface $request,
        #[\SensitiveParameter] ResponseInterface $response,
    ): array {
        $status = $response->getStatusCode();
        try {
            $read = Answer::read((string) $response->getBody(), $dataType);
        } catch (\Throwable) {
            // Nothing of what failed goes with it: it may quote the answer.
            $read = null;
        }
        if ($read === null) {
            throw new ApiException(Messages::ANSWER_UNREADABLE, $status);
        }

        return [$read, $status, $response->getHeaders()];
    }
}
