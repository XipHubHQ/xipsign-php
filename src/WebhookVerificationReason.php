<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * Why XipSign::verifyWebhook refused a request.
 */
enum WebhookVerificationReason: string
{
    /** No secret was given, or one isn't whsec_ and the base64 of a key. */
    case SecretInvalid = 'secret_invalid';

    /** The tolerance given is less than 0. */
    case ToleranceInvalid = 'tolerance_invalid';

    /** The request has no webhook-id, webhook-timestamp or webhook-signature. */
    case HeadersMissing = 'headers_missing';

    /** webhook-timestamp isn't a count of whole seconds. */
    case TimestampInvalid = 'timestamp_invalid';

    /** webhook-timestamp is further from now than the tolerance. */
    case TimestampOutsideTolerance = 'timestamp_outside_tolerance';

    /** The body, signed, isn't an event. */
    case BodyInvalid = 'body_invalid';

    /** No v1 signature in webhook-signature is the request's under any secret given. */
    case SignatureMismatch = 'signature_mismatch';
}
