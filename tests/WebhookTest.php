<?php

// The check that a webhook came from XipSign, held to testdata/webhooks.json, the cases another
// language's check reads as they are: each is taken, answering its event, or refused for its reason.

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests;

use PHPUnit\Framework\TestCase;
use XipHub\XipSign\Sdk\Messages;
use XipHub\XipSign\Sdk\Model\WebhookEvent;
use XipHub\XipSign\Sdk\Tests\Support\Contract;
use XipHub\XipSign\Sdk\WebhookCheck;
use XipHub\XipSign\Sdk\WebhookVerificationException;
use XipHub\XipSign\Sdk\WebhookVerificationReason;
use XipHub\XipSign\Sdk\XipSign;

final class WebhookTest extends TestCase
{
    // The cases the check is held to: the secrets, a request's headers and body, the instant it is
    // read at and the tolerance where it isn't the default, and the event it answers or the reason it
    // is refused for.
    private static function cases(): array
    {
        $file = json_decode(
            (string) file_get_contents(__DIR__ . '/../testdata/webhooks.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        self::assertNotEmpty($file['cases'], 'testdata/webhooks.json holds no case');

        return $file['cases'];
    }

    // A case's headers three ways: as written; by lowercase names, each a list, as PSR-7 and Symfony
    // hand a server them; and by names in title case, as getallheaders() does.
    private static function headersOf(array $case): array
    {
        $listed = [];
        $titled = [];
        foreach ($case['headers'] as $name => $value) {
            $listed[strtolower($name)] = [$value];
            $titled[ucwords(strtolower($name), '-')] = $value;
        }

        return ['as written' => $case['headers'], 'listed' => $listed, 'titled' => $titled];
    }

    private static function toleranceOf(array $case): int
    {
        return $case['tolerance_seconds'] ?? XipSign::WEBHOOK_TOLERANCE_SECONDS;
    }

    // A request's headers for a body, signed under a key as XipSign signs one, at the instant given.
    private static function signedAt(int $at, string $key, string $body): array
    {
        $id = 'msg_stand-in';

        return [
            'webhook-id' => $id,
            'webhook-timestamp' => (string) $at,
            'webhook-signature' => 'v1,' . base64_encode(hash_hmac('sha256', "$id.$at.$body", $key, true)),
        ];
    }

    // The body of the first case the check takes, an event as XipSign sends one.
    private static function takenBody(): string
    {
        foreach (self::cases() as $case) {
            if (($case['event'] ?? null) !== null) {
                return $case['body'];
            }
        }
        self::fail('testdata/webhooks.json holds no case the check takes');
    }

    // Why verifyWebhook refused a request.
    private static function reasonOf(
        string $body,
        array $headers,
        string|array $secret,
        int $tolerance = XipSign::WEBHOOK_TOLERANCE_SECONDS,
    ): WebhookVerificationReason {
        try {
            XipSign::verifyWebhook($body, $headers, $secret, $tolerance);
        } catch (WebhookVerificationException $refused) {
            return $refused->reason;
        }
        self::fail('The request was taken.');
    }

    public function testEachCaseIsTakenOrRefusedForItsReason(): void
    {
        foreach (self::cases() as $case) {
            foreach (self::headersOf($case) as $form => $headers) {
                $at = "{$case['name']}, its headers $form";
                try {
                    $event = WebhookCheck::verify(
                        $case['now'],
                        $case['body'],
                        $headers,
                        $case['secrets'],
                        self::toleranceOf($case),
                    );
                } catch (WebhookVerificationException $refused) {
                    self::assertSame($case['reason'] ?? null, $refused->reason->value, $at);
                    continue;
                }
                self::assertNotNull($case['event'] ?? null, "$at: taken");
                self::assertSame($case['event']['id'], $event->getId(), $at);
                self::assertSame($case['event']['type'], $event->getType(), $at);
            }
        }
    }

    public function testARefusalSaysOneThingAndQuotesNothingOfTheRequest(): void
    {
        $said = [];
        foreach (self::cases() as $case) {
            if (($case['event'] ?? null) !== null) {
                continue;
            }
            try {
                WebhookCheck::verify($case['now'], $case['body'], $case['headers'], $case['secrets'], self::toleranceOf($case));
                self::fail("{$case['name']}: taken");
            } catch (WebhookVerificationException $refused) {
                $said[$refused->getMessage()] = true;
                foreach ([$case['body'], ...$case['secrets'], ...array_values($case['headers'])] as $value) {
                    if (strlen($value) > 3) {
                        self::assertStringNotContainsString($value, $refused->getMessage(), $case['name']);
                    }
                }
                self::assertNull($refused->getPrevious(), $case['name']);
                // A trace keeps a call's arguments: the secrets' are there, and hidden.
                self::assertInstanceOf(\SensitiveParameterValue::class, $refused->getTrace()[0]['args'][3], $case['name']);
            }
        }

        self::assertSame([Messages::WEBHOOK_UNVERIFIED], array_keys($said));
    }

    public function testVerifyWebhookTakesARequestSignedNowAndNotOneSignedAnHourAgo(): void
    {
        $key = str_repeat('k', 32);
        $secret = 'whsec_' . base64_encode($key);
        $body = self::takenBody();

        $event = XipSign::verifyWebhook($body, self::signedAt(time(), $key, $body), $secret);

        self::assertInstanceOf(WebhookEvent::class, $event);
        self::assertSame(
            WebhookVerificationReason::TimestampOutsideTolerance,
            self::reasonOf($body, self::signedAt(time() - 3600, $key, $body), $secret),
        );
    }

    public function testVerifyWebhookTakesTheToleranceGiven(): void
    {
        $key = str_repeat('k', 32);
        $secret = 'whsec_' . base64_encode($key);
        $body = self::takenBody();
        $headers = self::signedAt(time() - 600, $key, $body);

        self::assertSame(WebhookVerificationReason::TimestampOutsideTolerance, self::reasonOf($body, $headers, $secret));
        self::assertInstanceOf(WebhookEvent::class, XipSign::verifyWebhook($body, $headers, $secret, 900));
        self::assertSame(WebhookVerificationReason::ToleranceInvalid, self::reasonOf($body, $headers, $secret, -1));
    }

    public function testVerifyWebhookTakesOneSecretOrEachOfTwo(): void
    {
        $key = str_repeat('k', 32);
        $other = 'whsec_' . base64_encode(str_repeat('o', 32));
        $secret = 'whsec_' . base64_encode($key);
        $body = self::takenBody();
        $headers = self::signedAt(time(), $key, $body);

        self::assertInstanceOf(WebhookEvent::class, XipSign::verifyWebhook($body, $headers, $secret));
        self::assertInstanceOf(WebhookEvent::class, XipSign::verifyWebhook($body, $headers, [$other, $secret]));
        self::assertSame(WebhookVerificationReason::SignatureMismatch, self::reasonOf($body, $headers, $other));
        self::assertSame(WebhookVerificationReason::SecretInvalid, self::reasonOf($body, $headers, []));
    }

    public function testASignedEventWithAMemberOfAnotherTypeIsRefusedAsNoEvent(): void
    {
        $key = str_repeat('k', 32);
        $secret = 'whsec_' . base64_encode($key);
        $taken = json_decode(self::takenBody(), true, 512, JSON_THROW_ON_ERROR);
        // The event as PHP writes it again is taken, so that each refusal below is its member's.
        $body = json_encode($taken, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(
            WebhookEvent::class,
            XipSign::verifyWebhook($body, self::signedAt(time(), $key, $body), $secret),
        );

        $changes = [
            'a time as a word' => static function (array &$event): void {
                $event['created_at'] = 'tomorrow';
            },
            "an envelope's title as a number" => static function (array &$event): void {
                $event['data']['title'] = 5;
            },
        ];
        foreach ($changes as $name => $change) {
            $event = $taken;
            $change($event);
            $body = json_encode($event, JSON_THROW_ON_ERROR);

            self::assertSame(
                WebhookVerificationReason::BodyInvalid,
                self::reasonOf($body, self::signedAt(time(), $key, $body), $secret),
                $name,
            );
        }
    }

    // A body the check takes, read now.
    private static function verified(string $body): WebhookEvent
    {
        $key = str_repeat('k', 32);

        return XipSign::verifyWebhook($body, self::signedAt(time(), $key, $body), 'whsec_' . base64_encode($key));
    }

    public function testAnEventOfARecipientsTurnNamesItsRecipientAndAnEnvelopesNamesNone(): void
    {
        $recipients = [];
        foreach (Contract::load()->webhookExamples as $name => $body) {
            $event = self::verified($body);
            $recipients[$name] = $event->getRecipientId();

            // What the SDK writes of the event holds the recipient where the body did.
            $written = json_decode(json_encode($event, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
            $given = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(isset($given['data']['recipient_id']), isset($written['data']['recipient_id']), $name);
            self::assertSame($given['data']['recipient_id'] ?? null, $written['data']['recipient_id'] ?? null, $name);
        }

        self::assertSame(
            [
                'envelope.completed' => null,
                'envelope.declined' => null,
                'envelope.expired' => null,
                'envelope.voided' => null,
                'recipient.approved' => '01JF8Q4ZK3M7T2V9W5X1YH0RAK',
                'recipient.handed_off' => '01JF8Q4ZK3M7T2V9W5X1YH0RAD',
                'recipient.signed' => '01JF8Q4ZK3M7T2V9W5X1YH0RAD',
            ],
            $recipients,
        );
    }

    public function testAnEventsTypeARoleAStatusAndAMemberAddedLaterAreTaken(): void
    {
        $event = json_decode(self::takenBody(), true, 512, JSON_THROW_ON_ERROR);
        $event['type'] = 'envelope.archived';
        $event['data']['status'] = 'archived';
        $event['data']['starred'] = true;
        $event['data']['recipients'][0]['role'] = 'witness';
        $event['data']['recipients'][0]['status'] = 'witnessed';
        $event['data']['recipient_id'] = '01JF8Q4ZK3M7T2V9W5X1YH0RAD';

        $read = self::verified(json_encode($event, JSON_THROW_ON_ERROR));

        self::assertSame('envelope.archived', $read->getType());
        self::assertSame('archived', $read->getData()->getStatus());
        self::assertSame('witness', $read->getData()->getRecipients()[0]->getRole());
        self::assertSame('witnessed', $read->getData()->getRecipients()[0]->getStatus());
        self::assertSame('01JF8Q4ZK3M7T2V9W5X1YH0RAD', $read->getRecipientId());
    }

    public function testASecretThatIsNoStringOrAHeaderOfNoStringIsRefusedAsNone(): void
    {
        // An array in PHP holds a value of any type: a secret that isn't a string is no secret, and a
        // header whose value isn't a string or a list of strings is none.
        $key = str_repeat('k', 32);
        $secret = 'whsec_' . base64_encode($key);
        $body = self::takenBody();
        $headers = self::signedAt(time(), $key, $body);

        self::assertSame(WebhookVerificationReason::SecretInvalid, self::reasonOf($body, $headers, [$secret, 7]));
        foreach ([7, null, ['msg_stand-in', 7], []] as $value) {
            self::assertSame(
                WebhookVerificationReason::HeadersMissing,
                self::reasonOf($body, ['webhook-id' => $value] + $headers, $secret),
                var_export($value, true),
            );
        }
    }

    public function testTheSecretIsHiddenInARefusalsTrace(): void
    {
        $secret = 'whsec_' . base64_encode(str_repeat('k', 32));

        try {
            XipSign::verifyWebhook('{}', [], $secret);
            self::fail('The request was taken.');
        } catch (WebhookVerificationException $refused) {
            self::assertSame(WebhookVerificationReason::HeadersMissing, $refused->reason);
            self::assertInstanceOf(\SensitiveParameterValue::class, $refused->getTrace()[0]['args'][3]);
            self::assertInstanceOf(\SensitiveParameterValue::class, $refused->getTrace()[1]['args'][2]);
            self::assertStringNotContainsString(substr($secret, 0, 15), (string) $refused);
        }
    }
}
