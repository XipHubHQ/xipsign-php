<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Utils;
use Psr\Http\Message\UriInterface;
use XipHub\XipSign\Sdk\Api\XipSignApi;
use XipHub\XipSign\Sdk\Model\WebhookEvent;

/**
 * Calls XipSign's API, and checks that a webhook came from XipSign. Each operation of the API is a
 * method of the client, named by its operation id. Each request it sends to the API carries your API
 * key, or a connected app's access token in its place, as a bearer token and names API_VERSION in
 * its Xip-Version header. A call that makes something takes the Idempotency-Key you make; the client
 * makes none up. A redirect is answered rather than followed, so that the key or token goes to the
 * API alone.
 */
class XipSign extends XipSignApi
{
    /** The version of XipSign's API this SDK is generated from, which every request names. */
    public const API_VERSION = ApiVersion::VERSION;

    /** The seconds a call may take, unless the client is given its own. */
    public const TIMEOUT_SECONDS = Config::TIMEOUT_SECONDS;

    /**
     * How far a webhook's webhook-timestamp may be from now, in seconds, either way, for
     * verifyWebhook to take it, unless it is given its own: Standard Webhooks' five minutes.
     */
    public const WEBHOOK_TOLERANCE_SECONDS = Config::WEBHOOK_TOLERANCE_SECONDS;

    /**
     * Makes a client from your API key, made in the developer console, or from the access token of
     * an app a person connected to their organization, which the calls for connected apps take.
     *
     * @param string      $apiKey  your API key, or the access token in its place, which no print of
     *                             the client shows
     * @param string|null $baseUrl where the API answers, https://api.xipsign.com unless you name
     *                             another: your key or token is sent to that address alone, over
     *                             https, or over http on localhost
     * @param float       $timeout the seconds a call may take
     *
     * @throws \InvalidArgumentException where the key or token is empty or only spaces, or holds a
     *                                   character a header can't carry, or where the base URL is
     *                                   neither https nor http on localhost
     */
    public function __construct(
        #[\SensitiveParameter] string $apiKey,
        ?string $baseUrl = null,
        float $timeout = self::TIMEOUT_SECONDS,
    ) {
        if (!self::sendable($apiKey)) {
            throw new \InvalidArgumentException(Messages::API_KEY_MISSING);
        }

        $address = self::address($baseUrl ?? ApiVersion::ORIGIN);
        $origin = $address->getScheme() . '://' . $address->getAuthority();
        $options = [
            'handler' => HandlerStack::create(new Signer($this->transport(), $origin, $apiKey)),
            'allow_redirects' => false,
            'timeout' => $timeout,
        ];
        // Over http the key or token goes in the clear, so no proxy the environment names may carry
        // it. An empty proxy is none: Guzzle reads none from the environment then, and pins cURL's to
        // none. Over https a proxy only tunnels, and the environment's is used.
        if ($address->getScheme() === 'http') {
            $options['proxy'] = '';
        }

        parent::__construct(new Client($options), (new Configuration())->setHost((string) $address));
    }

    /**
     * Answers the event a webhook carries, once its signature is XipSign's under one of your secrets
     * and its webhook-timestamp is no further from now than the tolerance. Take each event once:
     * XipSign sends one that isn't taken again, with the same webhook-id.
     *
     * @param string                         $body             the request's body as it came: a body
     *                                                         parsed as JSON and written again isn't
     *                                                         the one XipSign signed
     * @param array<string, string|string[]> $headers          the request's headers, their names in
     *                                                         any case
     * @param string|string[]                $secret           the webhook's signing secret, whsec_...,
     *                                                         or each of them while you hold two
     * @param int                            $toleranceSeconds how far webhook-timestamp may be from
     *                                                         now, in seconds, either way, 0 or more
     *
     * @throws WebhookVerificationException where it refuses the request, its reason saying why
     */
    public static function verifyWebhook(
        string $body,
        array $headers,
        #[\SensitiveParameter] string|array $secret,
        int $toleranceSeconds = self::WEBHOOK_TOLERANCE_SECONDS,
    ): WebhookEvent {
        return WebhookCheck::verify(time(), $body, $headers, $secret, $toleranceSeconds);
    }

    /**
     * What sends each request, under the one that signs it. The specs put a stand-in for the
     * network here.
     */
    protected function transport(): callable
    {
        return Utils::chooseHandler();
    }

    // Whether a header can carry the key or token: it holds more than spaces, and no control
    // character but a tab. Guzzle refuses a header that holds one, with the value quoted in its error.
    private static function sendable(#[\SensitiveParameter] string $apiKey): bool
    {
        return trim($apiKey) !== '' && preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $apiKey) !== 1;
    }

    // Where a client calls, one slash at its end gone: https, or http on this machine, by its name
    // or a loopback address written out, so that no name is looked up.
    private static function address(string $baseUrl): UriInterface
    {
        // Guzzle reads an http or https address that names no host as one of localhost's.
        if (preg_match('~\A[a-z]+://[^/?#]~i', $baseUrl) !== 1) {
            throw new \InvalidArgumentException(Messages::NOT_HTTPS);
        }
        try {
            $address = new Uri(str_ends_with($baseUrl, '/') ? substr($baseUrl, 0, -1) : $baseUrl);
        } catch (\InvalidArgumentException) {
            throw new \InvalidArgumentException(Messages::NOT_HTTPS);
        }
        $scheme = $address->getScheme();
        if ($scheme !== 'https' && !($scheme === 'http' && self::local($address->getHost()))) {
            throw new \InvalidArgumentException(Messages::NOT_HTTPS);
        }

        return $address;
    }

    // Whether a host is this machine: localhost, an IPv4 address of 127.0.0.0/8, or, in brackets,
    // ::1 or such an IPv4 address written in IPv6, as Go's net.IP.IsLoopback reads one.
    private static function local(string $host): bool
    {
        if ($host === 'localhost') {
            return true;
        }
        $ip = preg_match('~\A\[(.+)\]\z~', $host, $inner) === 1
            ? filter_var($inner[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
            : filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
        if ($ip === false) {
            return false;
        }
        $packed = (string) inet_pton($ip);
        if (strlen($packed) === 4) {
            return $packed[0] === "\x7f";
        }

        return $packed === inet_pton('::1')
            || (str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff") && $packed[12] === "\x7f");
    }
}
