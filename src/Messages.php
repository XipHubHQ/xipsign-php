<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * The SDK's own messages, each what happened and what to do. Their text never holds a key, a secret,
 * a signature or any of an answer.
 *
 * @internal
 */
final class Messages
{
    /** The client's, where it is given no API key or access token a request can carry. */
    public const API_KEY_MISSING = 'XipSign needs your API key or access token: new XipSign($apiKey). Make a key at ' . Config::API_KEYS_URL . '.';

    /**
     * The client's, where its base URL is neither https nor http on localhost: the key or token
     * would go in the clear.
     */
    public const NOT_HTTPS = '$baseUrl needs an https address.';

    /**
     * A model's, where a name that is none of its members is given a value, read, written into or
     * unset: the name, then the model.
     */
    public const MEMBER_UNKNOWN = "`%s` isn't a member of %s.";

    /** A call's, where its answer can't be read as the API's. */
    public const ANSWER_UNREADABLE = "The answer couldn't be read.";

    /** WebhookVerificationException's, where a request isn't one XipSign signed with your secret. */
    public const WEBHOOK_UNVERIFIED = "XipSign couldn't verify this webhook. Don't act on it.";
}
