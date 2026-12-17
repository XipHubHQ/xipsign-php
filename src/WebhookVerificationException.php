<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * What XipSign::verifyWebhook throws where it refuses a request: one message, whatever the reason,
 * with reason saying why.
 */
final class WebhookVerificationException extends \RuntimeException
{
    public function __construct(
        /** Why the request wasn't taken. */
        public readonly WebhookVerificationReason $reason,
    ) {
        parent::__construct(Messages::WEBHOOK_UNVERIFIED);
    }
}
