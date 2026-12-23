<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * The SDK's defaults: the one place each is set, which the code and its specs read, and which a call
 * may replace with a value of its own.
 *
 * @internal
 */
final class Config
{
    /** The seconds a call may take, unless the client is given its own. */
    public const TIMEOUT_SECONDS = 120;

    /**
     * How far a webhook's webhook-timestamp may be from now, in seconds, either way, for
     * XipSign::verifyWebhook to take it, unless it is given its own: Standard Webhooks' five minutes.
     */
    public const WEBHOOK_TOLERANCE_SECONDS = 300;

    /** Where a key is made: the developer console's Keys, which the message for a missing key names. */
    public const API_KEYS_URL = 'https://developer.xipsign.com/console/keys';
}
