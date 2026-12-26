<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests\Support;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use XipHub\XipSign\Sdk\XipSign;

/**
 * Stands in for XipSign's API: it keeps each request a client sends, as it would go over the
 * network, and answers with what the spec gives it, so that no spec reaches the network.
 */
final class StandIn
{
    // A test key's shape, made up by repetition.
    public const KEY = 'xipsign_key_test_' . 'a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1';

    // A connected app's access token, made up by repetition.
    public const TOKEN = 'b2b2b2b2b2b2b2b2b2b2b2b2b2b2b2b2';

    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<array> What Guzzle was asked to send each request with. */
    public array $options = [];

    private \Closure $answer;

    /** Answers every request with `$answer`'s response, or with what it throws or returns to fail. */
    public function __construct(\Closure $answer)
    {
        $this->answer = $answer;
    }

    /** One that answers every request with a status and a body. */
    public static function answering(int $status, array|string $body, array $headers = []): self
    {
        $body = is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body;

        return new self(static fn () => new Response(
            $status,
            $headers + ['Content-Type' => 'application/json'],
            $body,
        ));
    }

    public function __invoke(RequestInterface $request, array $options): PromiseInterface
    {
        $this->requests[] = $request;
        $this->options[] = $options;
        $answer = ($this->answer)($request);

        return $answer instanceof \Throwable ? Create::rejectionFor($answer) : Create::promiseFor($answer);
    }

    // A client holds its stand-in: printed, it shows none of what it keeps, so that a spec reads
    // what the client itself would show.
    public function __debugInfo(): array
    {
        return [];
    }

    /** A client whose every request comes here. */
    public function client(
        #[\SensitiveParameter] string $key = self::KEY,
        ?string $baseUrl = null,
        float $timeout = XipSign::TIMEOUT_SECONDS,
    ): XipSign {
        return new class ($this, $key, $baseUrl, $timeout) extends XipSign {
            public function __construct(
                private readonly StandIn $standIn,
                #[\SensitiveParameter] string $key,
                ?string $baseUrl,
                float $timeout,
            ) {
                parent::__construct($key, $baseUrl, $timeout);
            }

            protected function transport(): callable
            {
                return $this->standIn;
            }
        };
    }
}
