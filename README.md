# xipsign-php

XipSign's API for PHP, generated from its OpenAPI document, and a check that each webhook came from
XipSign.

## Send a document

Make a key in the [developer console](https://developer.xipsign.com/console/keys), then:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use XipHub\XipSign\Sdk\Model\CreateEnvelope;
use XipHub\XipSign\Sdk\Model\CreateEnvelopeDocumentsInner;
use XipHub\XipSign\Sdk\Model\CreateEnvelopeRecipientsInner;
use XipHub\XipSign\Sdk\XipSign;

$client = new XipSign(getenv('XIPSIGN_KEY'));

$envelope = $client->createEnvelope(bin2hex(random_bytes(16)), new CreateEnvelope([
    'title' => 'Closing agreement, 12 Alder Court',
    'documents' => [new CreateEnvelopeDocumentsInner([
        'name' => 'Closing agreement.pdf',
        'contentType' => 'application/pdf',
        'contentBase64' => base64_encode(file_get_contents('Closing agreement.pdf')),
    ])],
    'recipients' => [new CreateEnvelopeRecipientsInner([
        'name' => 'Jordan Reyes',
        'email' => 'jordan.reyes@example.com',
    ])],
    'expiresAt' => new DateTime('+30 days'),
]));

echo $envelope->getId(), "\n";
```

Each method of `XipSign` is an operation of the API, named by its operation id. It answers the
result, or throws an `ApiException`, whose `getRefusal()` is the API's refusal, or null where
there's none.

## Verify a webhook

```php
$event = XipSign::verifyWebhook(
    file_get_contents('php://input'),
    getallheaders(),
    getenv('XIPSIGN_WEBHOOK_SECRET'),
);
```

It answers the event, or throws a `WebhookVerificationException` whose `reason` says why.
