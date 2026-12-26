<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends each request: it names the version, adds the API key or access token where the request goes to
 * the API, and throws for every answer that isn't a success, keeping the API's own refusal and the
 * status, and nothing of any other answer. No answer of the API is a redirect, so one is thrown as a
 * refusal.
 *
 * @internal
 */
final class Signer
{
    // Each signer's key, apart from the object, so that printing a client shows none.
    private static ?\WeakMap $keys = null;

    private $transport;

    public function __construct(
        callable $transport,
        private readonly string $origin,
        #[\SensitiveParameter] string $apiKey,
    ) {
        $this->transport = $transport;
        self::$keys ??= new \WeakMap();
        self::$keys[$this] = $apiKey;
    }

    public function __invoke(RequestInterface $request, array $options): PromiseInterface
    {
        $signed = $request->withHeader('Xip-Version', ApiVersion::VERSION);
        $address = $request->getUri();
        if ($address->getScheme() . '://' . $address->getAuthority() === $this->origin) {
            $signed = $signed->withHeader('Authorization', 'Bearer ' . self::$keys[$this]);
        }

        try {
            $answer = ($this->transport)($signed, $options)->wait();
        } catch (\Throwable $failure) {
            throw $this->unanswered($failure, $request);
        }

        $status = $answer->getStatusCode();
        if ($status >= 200 && $status < 300) {
            return Create::promiseFor($answer);
        }

        throw self::refused($answer);
    }

    private static function refused(#[\SensitiveParameter] ResponseInterface $answer): ApiException
    {
        $status = $answer->getStatusCode();
        $body = (string) $answer->getBody();
        if (ApiException::refusalIn($body) === null) {
            return new ApiException("[$status]", $status);
        }

        return new ApiException("[$status]", $status, $answer->getHeaders(), $body);
    }

    // What a transport threw may hold the signed request, or part of an answer: neither goes on.
    private function unanswered(
        #[\SensitiveParameter] \Throwable $failure,
        RequestInterface $request,
    ): \Exception {
        if ($failure instanceof RequestException && $failure->getResponse() !== null) {
            $status = $failure->getResponse()->getStatusCode();

            return new ApiException("[$status] {$failure->getMessage()}", $status);
        }

        return new ConnectException($failure->getMessage(), $request);
    }
}
