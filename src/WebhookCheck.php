<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use XipHub\XipSign\Sdk\Model\WebhookEvent;

/**
 * The check that a webhook came from XipSign: Standard Webhooks' v1 signature, the base64
 * HMAC-SHA256, under your signing secret, of the request's webhook-id, a dot, its webhook-timestamp,
 * a dot and its body as it came. Each signature is compared by hash_equals, in constant time.
 * testdata/webhooks.json holds the cases it is held to, which another language's check reads as
 * they are.
 *
 * @internal
 */
final class WebhookCheck
{
    /** What a signing secret starts with, before the base64 of its key. */
    private const SECRET_PREFIX = 'whsec_';

    /** The version of the scheme each signature this check takes starts with. */
    private const SIGNATURE_VERSION = 'v1';

    /**
     * The check, at the instant now, in Unix seconds: the secrets, the tolerance, the headers, the
     * timestamp and how far it is from now, the signature, then the event, in that order, each
     * refusal its reason.
     *
     * @param array<string, string|string[]> $headers
     * @param string|string[]                $secret
     *
     * @throws WebhookVerificationException
     */
    public static function verify(
        int $now,
        string $body,
        array $headers,
        #[\SensitiveParameter] string|array $secret,
        int $toleranceSeconds,
    ): WebhookEvent {
        $keys = self::keysOf(is_string($secret) ? [$secret] : $secret);
        if ($keys === null) {
            throw new WebhookVerificationException(WebhookVerificationReason::SecretInvalid);
        }
        if ($toleranceSeconds < 0) {
            throw new WebhookVerificationException(WebhookVerificationReason::ToleranceInvalid);
        }
        $id = self::headerOf($headers, 'webhook-id');
        $timestamp = self::headerOf($headers, 'webhook-timestamp');
        $signatures = self::headerOf($headers, 'webhook-signature');
        if ($id === '' || $timestamp === '' || $signatures === '') {
            throw new WebhookVerificationException(WebhookVerificationReason::HeadersMissing);
        }
        if (preg_match('/\A[0-9]+\z/', $timestamp) !== 1) {
            throw new WebhookVerificationException(WebhookVerificationReason::TimestampInvalid);
        }
        if (!self::within($now, $timestamp, $toleranceSeconds)) {
            throw new WebhookVerificationException(WebhookVerificationReason::TimestampOutsideTolerance);
        }
        if (!self::signedByAny($keys, $signatures, "$id.$timestamp.$body")) {
            throw new WebhookVerificationException(WebhookVerificationReason::SignatureMismatch);
        }
        $event = Answer::read($body, WebhookEvent::class);
        if (!$event instanceof WebhookEvent) {
            throw new WebhookVerificationException(WebhookVerificationReason::BodyInvalid);
        }

        return $event;
    }

    // The HMAC key of each secret given, or null where none is given or one isn't whsec_ and the
    // base64 of a key.
    private static function keysOf(#[\SensitiveParameter] array $secrets): ?array
    {
        if ($secrets === []) {
            return null;
        }
        $keys = [];
        foreach ($secrets as $secret) {
            if (!is_string($secret) || !str_starts_with($secret, self::SECRET_PREFIX)) {
                return null;
            }
            $key = self::base64Bytes(substr($secret, strlen(self::SECRET_PREFIX)));
            if ($key === null || $key === '') {
                return null;
            }
            $keys[] = $key;
        }

        return $keys;
    }

    // A header's values, by its name in any case, joined by spaces, the names as written in sorted
    // order, or '' where the request has none. A value that isn't a string, or a list of strings, is
    // no header's, and the header counts as none.
    private static function headerOf(array $headers, string $name): string
    {
        $names = [];
        foreach (array_keys($headers) as $written) {
            if (strcasecmp((string) $written, $name) === 0) {
                $names[] = (string) $written;
            }
        }
        sort($names, SORT_STRING);
        $values = [];
        foreach ($names as $written) {
            $value = $headers[$written];
            foreach (is_array($value) ? $value : [$value] as $each) {
                if (!is_string($each)) {
                    return '';
                }
                $values[] = $each;
            }
        }

        return implode(' ', $values);
    }

    // Whether a timestamp of digits alone is no further from now than the tolerance, either way. A
    // count of seconds past PHP's largest integer is digits too, and as far from now as a count can be.
    private static function within(int $now, string $timestamp, int $toleranceSeconds): bool
    {
        $digits = ltrim($timestamp, '0');
        $largest = (string) PHP_INT_MAX;
        if (strlen($digits) > strlen($largest) || (strlen($digits) === strlen($largest) && strcmp($digits, $largest) > 0)) {
            return false;
        }

        return abs($now - (int) $digits) <= $toleranceSeconds;
    }

    // Whether any v1 signature in the header is the HMAC of signed under any of the keys.
    private static function signedByAny(#[\SensitiveParameter] array $keys, string $header, string $signed): bool
    {
        foreach (explode(' ', $header) as $entry) {
            $parts = explode(',', $entry, 2);
            if (count($parts) !== 2 || $parts[0] !== self::SIGNATURE_VERSION) {
                continue;
            }
            $signature = self::base64Bytes($parts[1]);
            if ($signature === null) {
                continue;
            }
            foreach ($keys as $key) {
                if (hash_equals(hash_hmac('sha256', $signed, $key, true), $signature)) {
                    return true;
                }
            }
        }

        return false;
    }

    // The bytes text holds in standard, padded base64, or null where it isn't that.
    private static function base64Bytes(string $text): ?string
    {
        if (strlen($text) % 4 !== 0 || preg_match('~\A[A-Za-z0-9+/]*={0,2}\z~', $text) !== 1) {
            return null;
        }
        $decoded = base64_decode($text, true);

        return $decoded === false ? null : $decoded;
    }
}
