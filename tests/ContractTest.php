<?php

// Each of the SDK's calls sends the request the API's document asks for: its method and path on the
// document's server, the API key or a connected app's access token as a bearer token, the version, and
// every parameter and body as the document's schemas take them. Each request a call sends is read
// against the document itself. The stand-in answers each with the document's own example, which the
// SDK reads.

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests;

use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;
use XipHub\XipSign\Sdk\Answer;
use XipHub\XipSign\Sdk\Api\XipSignApi;
use XipHub\XipSign\Sdk\Model;
use XipHub\XipSign\Sdk\ObjectSerializer;
use XipHub\XipSign\Sdk\Tests\Support\Contract;
use XipHub\XipSign\Sdk\Tests\Support\StandIn;
use XipHub\XipSign\Sdk\XipSign;

final class ContractTest extends TestCase
{
    private const ID = '01JF8Q4ZK3M7T2V9W5X1YH0RAB';

    // The document's example of a body, read as the SDK's model of it.
    private static function body(string $example, string $class): mixed
    {
        return ObjectSerializer::deserialize(json_decode($example, false, 512, JSON_THROW_ON_ERROR), $class);
    }

    // One request of each operation, with arguments the document takes and, where it takes a body,
    // the document's example of it.
    private static function calls(): array
    {
        return [
            'createEnvelope' => static fn (XipSign $client, string $example) => $client->createEnvelope('create-1', self::body($example, Model\CreateEnvelope::class)),
            'listEnvelopes' => static fn (XipSign $client) => $client->listEnvelopes('completed', 'cursor', null, 20),
            'searchEnvelopes' => static fn (XipSign $client, string $example) => $client->searchEnvelopes(self::body($example, Model\SearchEnvelopes::class)),
            'getEnvelope' => static fn (XipSign $client) => $client->getEnvelope(self::ID),
            'getSealedCopy' => static fn (XipSign $client) => $client->getSealedCopy(self::ID),
            'voidEnvelope' => static fn (XipSign $client) => $client->voidEnvelope(self::ID, 'void-1'),
            'convertDocument' => static fn (XipSign $client, string $example) => $client->convertDocument(self::body($example, Model\ConvertDocument::class)),
            'createSigningSession' => static fn (XipSign $client, string $example) => $client->createSigningSession(self::ID, 'session-1', self::body($example, Model\CreateSigningSession::class)),
            'createEnvelopeFromTemplate' => static fn (XipSign $client, string $example) => $client->createEnvelopeFromTemplate(self::ID, 'template-1', self::body($example, Model\CreateEnvelopeFromTemplate::class)),
            'createDraft' => static fn (XipSign $client, string $example) => $client->createDraft('draft-1', self::body($example, Model\CreateDraft::class)),
            'getConnection' => static fn (XipSign $client) => $client->getConnection(),
            'listSigningRequests' => static fn (XipSign $client) => $client->listSigningRequests('cursor', null, 20),
            'getSigningRequest' => static fn (XipSign $client) => $client->getSigningRequest(self::ID),
            'signSigningRequest' => static fn (XipSign $client, string $example) => $client->signSigningRequest(self::ID, 'sign-1', self::body($example, Model\SignSigningRequest::class)),
            'createWebhook' => static fn (XipSign $client, string $example) => $client->createWebhook('webhook-1', self::body($example, Model\CreateWebhook::class)),
            'deleteWebhook' => static fn (XipSign $client) => $client->deleteWebhook(self::ID),
        ];
    }

    // The document's operation of an id.
    private static function operation(Contract $document, string $id): array
    {
        foreach ($document->offered() as $operation) {
            if ($operation['id'] === $id) {
                return $operation;
            }
        }
        self::fail("The document offers no $id.");
    }

    private static function sorted(array $names): array
    {
        sort($names);

        return $names;
    }

    public function testTheSdkHasACallForEveryOperationItOffersAndNoOther(): void
    {
        $offered = self::sorted(array_column(Contract::load()->offered(), 'id'));

        self::assertSame($offered, self::sorted(array_keys(self::calls())));

        $generated = [];
        foreach ((new \ReflectionClass(XipSignApi::class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if (str_ends_with($method->getName(), 'WithHttpInfo')) {
                $generated[] = substr($method->getName(), 0, -strlen('WithHttpInfo'));
            }
        }
        self::assertSame($offered, self::sorted($generated));
    }

    public function testTheVersionTheSdkNamesIsTheOneXipVersionTakes(): void
    {
        $document = Contract::load();

        self::assertSame($document->version, XipSign::API_VERSION);
        foreach ($document->offered() as $operation) {
            self::assertSame([], $document->versionRefused($operation, XipSign::API_VERSION), $operation['id']);
        }
    }

    public function testEachCallSendsItsRequestAsTheDocumentAsksAndReadsItsExample(): void
    {
        $document = Contract::load();
        $calls = self::calls();
        foreach ($document->offered() as $operation) {
            $id = $operation['id'];
            $credential = $operation['takesToken'] ? StandIn::TOKEN : StandIn::KEY;
            $standIn = StandIn::answering($operation['success'], $operation['example'], ['Content-Type' => $operation['type']]);

            $calls[$id]($standIn->client($credential), $operation['requestExample']);

            self::assertCount(1, $standIn->requests, $id);
            $request = $standIn->requests[0];
            self::assertSame(["Bearer $credential"], $request->getHeader('Authorization'), $id);
            self::assertSame([$id, []], $document->readRequest($request, XipSign::API_VERSION), $id);
            self::assertSame(
                [],
                $document->readAnswer($operation, $operation['success'], $operation['example']),
                $id,
            );
        }
    }

    public function testEachKindOfFieldIsSentAsTheDocumentTakesIt(): void
    {
        // The document gives a field as one of seven kinds, each a schema of its own, and the SDK as
        // one model whose kind names it: each kind the SDK sends must fit its own schema and no other.
        $document = Contract::load();
        $create = self::operation($document, 'createEnvelope');
        $fields = [];
        foreach (['signature', 'initials', 'date', 'name', 'text', 'checkbox', 'attachment'] as $kind) {
            $field = new Model\CreateEnvelopeFieldsInner([
                'kind' => $kind,
                'recipient' => 1,
                'document' => 1,
                'page' => 1,
                'x' => 72,
                'y' => 640,
                'width' => 216,
                'height' => 48,
            ]);
            if ($kind === 'text') {
                $field->setValue('12 Alder Court');
                // Shown only where the box is ticked: the sixth field, counting from 1.
                $field->setShownWhen(new Model\CreateEnvelopeFieldsInnerShownWhen(['field' => 6, 'checked' => true]));
            } elseif ($kind === 'checkbox') {
                $field->setValue(true);
            } elseif ($kind === 'attachment') {
                $field->setLabel('Proof of insurance');
            }
            $fields[] = $field;
        }
        $body = self::body($create['requestExample'], Model\CreateEnvelope::class)->setFields($fields);
        $standIn = StandIn::answering($create['success'], $create['example']);

        $standIn->client()->createEnvelope('fields-1', $body);

        self::assertSame(['createEnvelope', []], $document->readRequest($standIn->requests[0], XipSign::API_VERSION));
        $sent = json_decode((string) $standIn->requests[0]->getBody(), false, 512, JSON_THROW_ON_ERROR)->fields;
        self::assertEquals((object) ['field' => 6, 'checked' => true], $sent[4]->shown_when);
        self::assertSame('Proof of insurance', $sent[6]->label);
    }

    public function testWhatASignerFillsInIsSentAsTheDocumentTakesIt(): void
    {
        // The document gives what a signer fills in as a field with a text or one with a tick, and the
        // SDK as one model: each the SDK sends must fit one of the two.
        $document = Contract::load();
        $sign = self::operation($document, 'signSigningRequest');
        $body = new Model\SignSigningRequest([
            'fields' => [
                new Model\SignSigningRequestFieldsInner(['field' => self::ID, 'text' => '$250,000']),
                new Model\SignSigningRequestFieldsInner(['field' => self::ID, 'checked' => false]),
            ],
            'timeZone' => 'America/New_York',
            // The API takes exactly one of instruction and reference.
            'instruction' => 'Sign the closing agreement.',
        ]);
        $standIn = StandIn::answering($sign['success'], $sign['example']);

        $standIn->client(StandIn::TOKEN)->signSigningRequest(self::ID, 'sign-1', $body);

        self::assertSame(['signSigningRequest', []], $document->readRequest($standIn->requests[0], XipSign::API_VERSION));
    }

    public function testEachBodyTheWebhooksPostIsTypedByTheSdk(): void
    {
        // Every event the document posts is one WebhookEvent, its type named in it: each event's
        // example is read as verifyWebhook reads a body and written back, and what the SDK writes is
        // held to the event's schema.
        $document = Contract::load();
        self::assertSame(
            [
                'envelope.completed',
                'envelope.declined',
                'envelope.expired',
                'envelope.voided',
                'recipient.approved',
                'recipient.handed_off',
                'recipient.signed',
            ],
            array_keys($document->webhooks),
        );

        foreach ($document->webhooks as $name => $schema) {
            $event = Answer::read($document->webhookExamples[$name], Model\WebhookEvent::class);
            self::assertInstanceOf(Model\WebhookEvent::class, $event, $name);
            self::assertSame($name, $event->getType());
            $written = json_decode(
                json_encode(ObjectSerializer::sanitizeForSerialization($event), JSON_THROW_ON_ERROR),
                false,
                512,
                JSON_THROW_ON_ERROR,
            );
            $example = json_decode($document->webhookExamples[$name], false, 512, JSON_THROW_ON_ERROR);

            self::assertSame([], $document->check($schema, self::asRead($written, $example), $name), $name);
        }
    }

    // PHP writes a time to the second, so each time written is held to the example's at its place,
    // and the example's own string takes its place.
    private static function asRead(mixed $written, mixed $example): mixed
    {
        if ($written instanceof \stdClass) {
            foreach (get_object_vars($written) as $name => $member) {
                $written->{$name} = self::asRead($member, $example->{$name} ?? null);
            }
        } elseif (is_array($written)) {
            foreach ($written as $index => $item) {
                $written[$index] = self::asRead($item, $example[$index] ?? null);
            }
        } elseif (is_string($written) && preg_match('/^\d{4}-\d\d-\d\dT/', $written) === 1) {
            self::assertSame(
                (new \DateTimeImmutable((string) $example))->getTimestamp(),
                (new \DateTimeImmutable($written))->getTimestamp(),
            );

            return $example;
        }

        return $written;
    }

    // The reader is held to failing too: each thing the document refuses in a request or an answer
    // is refused, by name, so that a spec reading the SDK's requests as fitting can fail.

    public function testTheReaderRefusesWhatARequestGetsWrong(): void
    {
        $document = Contract::load();
        $signed = static fn (array $more = []) => $more + [
            'Authorization' => 'Bearer ' . StandIn::KEY,
            'Xip-Version' => XipSign::API_VERSION,
        ];
        $envelopes = 'https://api.xipsign.com/envelopes';
        $untyped = json_decode(self::operation($document, 'createEnvelope')['requestExample'], true, 512, JSON_THROW_ON_ERROR);
        $untyped['fields'][0]['kind'] = 'text';
        $untyped['fields'][0]['value'] = true;
        $cases = [
            'a request it takes' => [
                new Request('GET', "$envelopes?limit=100", $signed()),
                'listEnvelopes',
                [],
            ],
            'no key, the version twice, a limit past the most and a parameter it does not take' => [
                new Request('GET', "$envelopes?limit=101&color=red", ['Xip-Version' => [XipSign::API_VERSION, XipSign::API_VERSION]]),
                'listEnvelopes',
                [
                    'Authorization is not one bearer key',
                    'Xip-Version is not ' . XipSign::API_VERSION,
                    'query limit is past its maximum of 100',
                    'header Xip-Version is sent 2 times',
                    'query color is no parameter of listEnvelopes',
                ],
            ],
            'no idempotency key, and a body with a member it does not take and none it needs' => [
                new Request('POST', $envelopes, $signed(['Content-Type' => 'application/json']), '{"colour":"red"}'),
                'createEnvelope',
                [
                    'header Idempotency-Key is missing',
                    'body.colour is no member it takes',
                    'body.title is missing',
                    'body.documents is missing',
                    'body.recipients is missing',
                    'body.expires_at is missing',
                ],
            ],
            'a field whose value fits no kind' => [
                new Request(
                    'POST',
                    $envelopes,
                    $signed(['Content-Type' => 'application/json', 'Idempotency-Key' => 'fields-1']),
                    json_encode($untyped, JSON_THROW_ON_ERROR),
                ),
                'createEnvelope',
                ['body.fields[0] fits 0 of its oneOf'],
            ],
            'a body where the operation takes none' => [
                new Request('GET', "$envelopes/" . self::ID, $signed(), '{}'),
                'getEnvelope',
                ['a body the operation takes none of'],
            ],
            'another server' => [
                new Request('GET', 'https://api.example.com/envelopes/' . self::ID, $signed()),
                '',
                ['GET https://api.example.com/envelopes/' . self::ID . ' is no operation of the document'],
            ],
        ];
        foreach ($cases as $name => [$request, $id, $refused]) {
            [$read, $found] = $document->readRequest($request, XipSign::API_VERSION);

            self::assertSame($id, $read, $name);
            self::assertEqualsCanonicalizing($refused, $found, $name);
        }
    }

    public function testTheReaderRefusesWhatAnAnswerGetsWrong(): void
    {
        $document = Contract::load();
        $getEnvelope = self::operation($document, 'getEnvelope');
        $getSealedCopy = self::operation($document, 'getSealedCopy');
        $with = static function (array $operation, string $member, mixed $value): string {
            $answer = json_decode($operation['example'], true, 512, JSON_THROW_ON_ERROR);
            $answer[$member] = $value;

            return json_encode($answer, JSON_THROW_ON_ERROR);
        };
        $cases = [
            'a title that is a number' => [
                $getEnvelope, 200, $with($getEnvelope, 'title', 5),
                ['answer.title is not of the type "string"'],
            ],
            "an envelope's status the document doesn't list" => [
                $getEnvelope, 200, $with($getEnvelope, 'status', 'archived'),
                ['answer.status is "archived", none of ["sent","signed","completed","expired","voided","declined"]'],
            ],
            'a size that is no whole number' => [
                $getSealedCopy, 200, $with($getSealedCopy, 'size_bytes', 1.5),
                ['answer.size_bytes is not of the type "integer"'],
            ],
            'a member it does not take' => [
                $getEnvelope, 200, $with($getEnvelope, 'starred', true),
                ['answer.starred is no member it takes'],
            ],
            "a status the operation doesn't give" => [
                $getEnvelope, 418, '',
                ['getEnvelope gives no 418'],
            ],
        ];
        foreach ($cases as $name => [$operation, $status, $answer, $refused]) {
            self::assertSame($refused, $document->readAnswer($operation, $status, $answer), $name);
        }
    }

    public function testTheReaderRefusesASchemaKeywordItDoesNotRead(): void
    {
        self::assertSame(
            ['value: the contract reads no allOf, which its schema gives'],
            Contract::load()->check((object) ['allOf' => [(object) ['type' => 'string']]], 'text', 'value'),
        );
    }
}
