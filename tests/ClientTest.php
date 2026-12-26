<?php

// The client: it starts only with an API key or an access token a header can carry, sends it to the
// API alone, through no proxy over http, keeps it out of everything printed, follows no redirect,
// reads what the API answers, refuses an answer that lacks a member or holds one of another type, and
// answers a failure with one error, which keeps the API's refusal, its headers among it, and the
// status, and nothing else of an answer. A model reaches each of its members by its name, as an offset
// or as a property, a member by reference, so that a write into it lands, and refuses any other name,
// which no request could carry, before anything is sent; a send or a print leaves each element of a
// model's arrays as it was, whatever refers to it; what the API checks of a request is left to the
// API.

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests;

use GuzzleHttp\Exception\ConnectException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use XipHub\XipSign\Sdk\ApiException;
use XipHub\XipSign\Sdk\ApiVersion;
use XipHub\XipSign\Sdk\Messages;
use XipHub\XipSign\Sdk\Model;
use XipHub\XipSign\Sdk\ObjectSerializer;
use XipHub\XipSign\Sdk\Tests\Support\Contract;
use XipHub\XipSign\Sdk\Tests\Support\StandIn;
use XipHub\XipSign\Sdk\XipSign;

final class ClientTest extends TestCase
{
    private const ID = '01JF8Q4ZK3M7T2V9W5X1YH0RAB';
    private const LOCATION = 'https://files.example.com/sealed?signature=example';
    private const REFUSAL = '{"error":{"code":"unauthorized","message":"stand-in","request_id":"' . self::ID . '"}}';

    // The document's example of an operation's answer.
    private static function example(string $id): string
    {
        foreach (Contract::load()->offered() as $operation) {
            if ($operation['id'] === $id) {
                return $operation['example'];
            }
        }
        self::fail("The document gives no example of $id.");
    }

    // The document's example of the body an operation takes, read as the SDK's model of it.
    private static function bodyOf(string $id, string $class): mixed
    {
        foreach (Contract::load()->offered() as $operation) {
            if ($operation['id'] === $id) {
                return ObjectSerializer::deserialize(
                    json_decode($operation['requestExample'], false, 512, JSON_THROW_ON_ERROR),
                    $class,
                );
            }
        }
        self::fail("The document gives no example of the body $id takes.");
    }

    // A JSON object with a change made to its members.
    private static function with(string $object, \Closure $change): string
    {
        $members = json_decode($object, true, 512, JSON_THROW_ON_ERROR);
        $change($members);

        return json_encode($members, JSON_THROW_ON_ERROR);
    }

    // Everything PHP shows of a value when it is printed or dumped.
    private static function printed(mixed $value): string
    {
        ob_start();
        var_dump($value);

        return ob_get_clean() . print_r($value, true);
    }

    private static function failureOf(\Closure $call): ApiException
    {
        try {
            $call();
        } catch (ApiException $failure) {
            return $failure;
        }
        self::fail('The call did not fail.');
    }

    // What a request's body says, as JSON.
    private static function sent(StandIn $standIn, int $index): \stdClass
    {
        return json_decode((string) $standIn->requests[$index]->getBody(), false, 512, JSON_THROW_ON_ERROR);
    }

    // An envelope as the API answers it, with a change made to its members, read as the SDK's model
    // of it, which names each member it lacks.
    private static function envelopeWith(\Closure $change): Model\Envelope
    {
        return ObjectSerializer::deserialize(json_decode(self::with(self::example('getEnvelope'), $change)), Model\Envelope::class);
    }

    // What a signing request shows as filled in, read from the document's example with its first
    // value the one given.
    private static function filledValue(array $value): Model\SigningRequestFilledInnerValue
    {
        $signing = self::with(self::example('getSigningRequest'), static function (array &$members) use ($value): void {
            $members['filled'][0]['value'] = $value;
        });

        return StandIn::answering(200, $signing)->client(StandIn::TOKEN)->getSigningRequest(self::ID)->getFilled()[0]->getValue();
    }

    public function testTheClientRefusesToStartWithoutAKeyARequestCanCarry(): void
    {
        foreach (['', '   ', "\t", "a key\nand a line", "a key\x00", "a key\x7f"] as $key) {
            try {
                new XipSign($key);
                self::fail('The client started with ' . json_encode($key) . '.');
            } catch (\InvalidArgumentException $refused) {
                self::assertSame(Messages::API_KEY_MISSING, $refused->getMessage());
                self::assertNull($refused->getPrevious());
                // phpunit.xml.dist keeps arguments in traces: the key's is there, and hidden.
                self::assertInstanceOf(\SensitiveParameterValue::class, $refused->getTrace()[0]['args'][0]);
                if (trim($key) !== '') {
                    self::assertStringNotContainsString($key, (string) $refused);
                }
            }
        }
    }

    public function testAKeyAHeaderCanCarryIsSentAsItIsGiven(): void
    {
        // The API answers a key it doesn't take: the client sends any a header can carry.
        foreach (['example key', "example\tkey", 'example-kéy'] as $key) {
            $standIn = StandIn::answering(200, self::example('getEnvelope'));

            $standIn->client($key)->getEnvelope(self::ID);

            self::assertSame(["Bearer $key"], $standIn->requests[0]->getHeader('Authorization'));
        }
    }

    public function testABaseUrlThatIsNeitherHttpsNorHttpOnThisMachineIsRefused(): void
    {
        foreach (
            [
                'http://api.xipsign.com',
                'ftp://api.xipsign.com',
                'http://localhost.example.com:8080',
                'http://127.0.0.1.example.com',
                'http://0.0.0.0:8080',
                'http://[::]:8080',
                'http://[::2]:8080',
                'https:api.xipsign.com',
                'https:',
                'http:',
                'https:/envelopes',
                'api.xipsign.com',
                'not an address',
            ] as $address
        ) {
            try {
                new XipSign(StandIn::KEY, $address);
                self::fail("$address was taken.");
            } catch (\InvalidArgumentException $refused) {
                self::assertSame(Messages::NOT_HTTPS, $refused->getMessage(), $address);
            }
        }
    }

    public function testTheClientTakesAnHttpsBaseUrlAndOneOnThisMachine(): void
    {
        foreach (
            [
                'https://api.xipsign.com',
                'HTTPS://API.EXAMPLE.COM',
                'http://localhost:8080',
                'http://127.0.0.1:8080',
                'http://127.1.2.3:8080',
                'http://[::1]:8080',
                'http://[::ffff:127.0.0.1]:8080',
            ] as $address
        ) {
            self::assertInstanceOf(XipSign::class, new XipSign(StandIn::KEY, $address), $address);
        }
    }

    public function testTheClientCallsTheApisOwnAddressUnlessGivenAnotherAndSendsTheKeyThere(): void
    {
        $usual = StandIn::answering(200, self::example('getEnvelope'));

        $usual->client()->getEnvelope(self::ID);

        self::assertSame('https://api.xipsign.com/envelopes/' . self::ID, (string) $usual->requests[0]->getUri());
        foreach (
            [
                'https://api.example.com/' => 'https://api.example.com/envelopes/',
                'http://localhost:8080' => 'http://localhost:8080/envelopes/',
                'http://127.0.0.1:3000' => 'http://127.0.0.1:3000/envelopes/',
                'http://[::1]:3000' => 'http://[::1]:3000/envelopes/',
            ] as $address => $expected
        ) {
            $other = StandIn::answering(200, self::example('getEnvelope'));

            $other->client(baseUrl: $address)->getEnvelope(self::ID);

            self::assertSame($expected . self::ID, (string) $other->requests[0]->getUri());
            self::assertSame(['Bearer ' . StandIn::KEY], $other->requests[0]->getHeader('Authorization'));
        }
    }

    public function testEachRequestCarriesTheKeyTheVersionAndTheSdksName(): void
    {
        $standIn = StandIn::answering(200, self::example('getEnvelope'));

        $standIn->client()->getEnvelope(self::ID);

        $request = $standIn->requests[0];
        self::assertSame(['Bearer ' . StandIn::KEY], $request->getHeader('Authorization'));
        self::assertSame([ApiVersion::VERSION], $request->getHeader('Xip-Version'));
        self::assertSame(ApiVersion::VERSION, XipSign::API_VERSION);
        self::assertMatchesRegularExpression('#\Axipsign-php/\d+\.\d+\.\d+\z#', $request->getHeaderLine('User-Agent'));
    }

    public function testARequestToAnotherAddressGoesWithoutTheKey(): void
    {
        foreach (
            [
                'http://api.xipsign.com',
                'https://api.xipsign.com.example.com',
                'https://api.xipsign.com:8443',
                'https://example.com',
            ] as $address
        ) {
            $standIn = StandIn::answering(200, self::example('getEnvelope'));
            $client = $standIn->client();
            $client->getConfig()->setHost($address);

            $client->getEnvelope(self::ID);

            self::assertSame($address . '/envelopes/' . self::ID, (string) $standIn->requests[0]->getUri());
            self::assertFalse($standIn->requests[0]->hasHeader('Authorization'), $address);
        }
    }

    public function testOverHttpTheClientUsesNoProxyAndOverHttpsTheEnvironmentsOwn(): void
    {
        // A proxy the environment names would carry the key over http in the clear, so a client on
        // this machine's http asks Guzzle for none. Over https a proxy only tunnels, and the
        // environment's is kept.
        $proxy = 'http://proxy.example.com:3128';
        $kept = [];
        foreach (['HTTP_PROXY', 'HTTPS_PROXY'] as $name) {
            $kept[$name] = [getenv($name), $_SERVER[$name] ?? null];
            putenv("$name=$proxy");
            $_SERVER[$name] = $proxy;
        }
        try {
            $local = StandIn::answering(200, self::example('getEnvelope'));
            $remote = StandIn::answering(200, self::example('getEnvelope'));

            $local->client(baseUrl: 'http://localhost:8080')->getEnvelope(self::ID);
            $remote->client()->getEnvelope(self::ID);

            self::assertSame('', $local->options[0]['proxy']);
            self::assertSame($proxy, $remote->options[0]['proxy']['https']);
        } finally {
            foreach ($kept as $name => [$environment, $server]) {
                putenv($environment === false ? $name : "$name=$environment");
                if ($server === null) {
                    unset($_SERVER[$name]);
                } else {
                    $_SERVER[$name] = $server;
                }
            }
        }
    }

    public function testEachClientKeepsItsKeyToItself(): void
    {
        $a = StandIn::answering(200, self::example('getEnvelope'));
        $b = StandIn::answering(200, self::example('getEnvelope'));
        $first = $a->client('key-a');
        $second = $b->client('key-b');

        $first->getEnvelope(self::ID);
        $second->getEnvelope(self::ID);

        self::assertSame(['Bearer key-a'], $a->requests[0]->getHeader('Authorization'));
        self::assertSame(['Bearer key-b'], $b->requests[0]->getHeader('Authorization'));
    }

    public function testACallMayTake120SecondsUnlessTheClientIsGivenAnotherTimeout(): void
    {
        $usual = StandIn::answering(200, self::example('getEnvelope'));
        $own = StandIn::answering(200, self::example('getEnvelope'));

        $usual->client()->getEnvelope(self::ID);
        $own->client(timeout: 5)->getEnvelope(self::ID);

        self::assertEquals(120, $usual->options[0]['timeout']);
        self::assertEquals(5, $own->options[0]['timeout']);
    }

    public function testTheClientShowsNoKeyWhenPrinted(): void
    {
        $standIn = StandIn::answering(200, self::example('getEnvelope'));
        $client = $standIn->client('example-key');
        $client->getEnvelope(self::ID);

        self::assertStringNotContainsString('example-key', self::printed($client));
        self::assertStringNotContainsString('example-key', self::printed(new XipSign('example-key')));
    }

    public function testAnAccessTokenIsSentToTheApiAloneAndShownNowhere(): void
    {
        // A connected app's access token is the client's one credential in a key's place.
        // One short enough that a trace, which keeps the first 15 characters of an argument, would
        // show it whole.
        $token = 'example-token';
        $standIn = StandIn::answering(200, self::example('getConnection'));
        $client = $standIn->client($token);

        $client->getConnection();
        $client->getConfig()->setHost('https://example.com');
        $client->getConnection();
        // Written out in these two, so that no closure captures the token into an error's trace.
        $refused = self::failureOf(static fn () => StandIn::answering(401, self::REFUSAL)->client('example-token')->getConnection());
        $unanswered = self::failureOf(
            static fn () => (new StandIn(static fn (RequestInterface $sent) => new ConnectException('No answer.', $sent)))
                ->client('example-token')->getConnection(),
        );

        self::assertSame(["Bearer $token"], $standIn->requests[0]->getHeader('Authorization'));
        self::assertFalse($standIn->requests[1]->hasHeader('Authorization'));
        foreach ([$client, new XipSign($token), $refused, $unanswered] as $value) {
            self::assertStringNotContainsString($token, self::printed($value));
        }
        self::assertStringNotContainsString($token, $refused . $unanswered);
    }

    public function testARedirectIsNotFollowed(): void
    {
        $standIn = StandIn::answering(302, '', ['Location' => self::LOCATION]);

        $failure = self::failureOf(static fn () => $standIn->client()->getEnvelope(self::ID));

        self::assertSame(302, $failure->getCode());
        self::assertSame('[302]', $failure->getMessage());
        self::assertNull($failure->getResponseBody());
        self::assertSame([], $failure->getResponseHeaders());
        self::assertCount(1, $standIn->requests);
    }

    public function testARefusalIsReadInTheApisWords(): void
    {
        $standIn = StandIn::answering(401, self::REFUSAL);

        $failure = self::failureOf(static fn () => $standIn->client('example-key')->getEnvelope(self::ID));

        self::assertSame(401, $failure->getCode());
        self::assertSame('[401]', $failure->getMessage());
        self::assertSame(self::REFUSAL, $failure->getResponseBody());
        self::assertSame('unauthorized', $failure->getRefusal()->getError()->getCode());
        self::assertSame(self::ID, $failure->getRefusal()->getError()->getRequestId());
        self::assertStringNotContainsString('example-key', (string) $failure . self::printed($failure));
    }

    public function testARefusalKeepsItsHeadersRetryAfterAmongThem(): void
    {
        $refusal = '{"error":{"code":"rate_limit_exceeded","message":"stand-in","request_id":"' . self::ID . '"}}';
        $standIn = StandIn::answering(429, $refusal, ['Retry-After' => '30']);

        $failure = self::failureOf(static fn () => $standIn->client()->getEnvelope(self::ID));

        self::assertSame('rate_limit_exceeded', $failure->getRefusal()?->getError()->getCode());
        self::assertSame(['30'], $failure->getResponseHeaders()['Retry-After']);
    }

    public function testWhatTheApiChecksIsLeftToTheApi(): void
    {
        // The API checks each value a request carries and refuses in its own words: a call without
        // its key or its body, or with a key past its limit, is sent, and the API's refusal read.
        $refusal = '{"error":{"code":"invalid_request","message":"stand-in","request_id":"' . self::ID . '"}}';
        $standIn = StandIn::answering(400, $refusal);
        $client = $standIn->client();
        $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);
        $long = str_repeat('k', 256);

        foreach ([[null, null], ['', $body], [$long, $body]] as [$key, $sent]) {
            $failure = self::failureOf(static fn () => $client->createEnvelope($key, $sent));

            self::assertSame('invalid_request', $failure->getRefusal()?->getError()->getCode());
        }

        self::assertCount(3, $standIn->requests);
        self::assertFalse($standIn->requests[0]->hasHeader('Idempotency-Key'));
        self::assertSame('', (string) $standIn->requests[0]->getBody());
        self::assertSame([''], $standIn->requests[1]->getHeader('Idempotency-Key'));
        self::assertSame([$long], $standIn->requests[2]->getHeader('Idempotency-Key'));
    }

    public function testAModelTakesAnyValueAndTheCallSendsItAsItIsGiven(): void
    {
        // A value past the document's limits, or of a set it doesn't list, is the API's to refuse.
        $standIn = StandIn::answering(200, self::example('searchEnvelopes'));
        $client = $standIn->client();

        $client->searchEnvelopes((new Model\SearchEnvelopes())->setQ('')->setLimit(500)->setState('archived'));
        $client->listEnvelopes('archived', null, null, 0);

        $search = self::sent($standIn, 0);
        self::assertSame('', $search->q);
        self::assertSame(500, $search->limit);
        self::assertSame('archived', $search->state);
        self::assertSame('state=archived&limit=0', $standIn->requests[1]->getUri()->getQuery());
    }

    public function testANameThatIsNoneOfTheModelsMembersIsRefusedBeforeAnythingIsSent(): void
    {
        // A name the model doesn't hold reaches none of its members: a value given or written into by
        // it would be left out of the request, and a read or an unset by it would reach nothing, with
        // no word. By the constructor's array, as an offset or as a property, the body and each model
        // it holds refuse the name, naming it, however it is used. The API's own name for a member is
        // none of the model's, as `expires_at` is for `expiresAt`.
        $ways = [
            ['routng', 'CreateEnvelope', static fn (Model\CreateEnvelope $body) => new Model\CreateEnvelope([
                'title' => $body->getTitle(),
                'routng' => 'at_once',
            ])],
            ['expires_at', 'CreateEnvelope', static fn (Model\CreateEnvelope $body) => new Model\CreateEnvelope([
                'title' => $body->getTitle(),
                'expires_at' => new \DateTime('+30 days'),
            ])],
            ['feilds', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body['feilds'] = $body->getFields();

                return $body;
            }],
            ['null', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body[] = 'at_once';

                return $body;
            }],
            ['routng', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body->routng = 'at_once';

                return $body;
            }],
            ['emial', 'CreateEnvelopeRecipientsInner', static fn (Model\CreateEnvelope $body) => $body->setRecipients([
                new Model\CreateEnvelopeRecipientsInner(['name' => 'Jordan Reyes', 'emial' => 'jordan.reyes@example.com']),
            ])],
            ['emial', 'CreateEnvelopeRecipientsInner', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $recipient = $body->getRecipients()[0];
                $recipient['emial'] = 'jordan.reyes@example.com';

                return $body;
            }],
            ['emial', 'CreateEnvelopeRecipientsInner', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $recipient = $body->getRecipients()[0];
                $recipient->emial = 'jordan.reyes@example.com';

                return $body;
            }],
            ['titel', 'CreateEnvelope', static fn (Model\CreateEnvelope $body) => $body->setTitle($body['titel'])],
            ['titel', 'CreateEnvelope', static fn (Model\CreateEnvelope $body) => $body->setTitle($body->titel)],
            ['feilds', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body['feilds'][] = $body->getFields()[0];

                return $body;
            }],
            ['feilds', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body->feilds[] = $body->getFields()[0];

                return $body;
            }],
            ['doucments', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body['doucments'][0]['name'] = 'Closing agreement, signed.pdf';

                return $body;
            }],
            ['doucments', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body->doucments[0]['name'] = 'Closing agreement, signed.pdf';

                return $body;
            }],
            ['nmae', 'CreateEnvelopeDocumentsInner', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body['documents'][0]['nmae'] = 'Closing agreement, signed.pdf';

                return $body;
            }],
            ['nmae', 'CreateEnvelopeDocumentsInner', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                $body->documents[0]->nmae = 'Closing agreement, signed.pdf';

                return $body;
            }],
            ['routng', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                unset($body['routng']);

                return $body;
            }],
            ['routng', 'CreateEnvelope', static function (Model\CreateEnvelope $body): Model\CreateEnvelope {
                unset($body->routng);

                return $body;
            }],
        ];

        foreach ($ways as $at => [$name, $model, $use]) {
            $standIn = StandIn::answering(201, self::example('createEnvelope'));
            $client = $standIn->client();
            try {
                $client->createEnvelope("member-$at", $use(self::bodyOf('createEnvelope', Model\CreateEnvelope::class)));
                self::fail("$model took `$name`.");
            } catch (\InvalidArgumentException $refused) {
                self::assertSame(sprintf(Messages::MEMBER_UNKNOWN, $name, $model), $refused->getMessage(), (string) $at);
            }

            self::assertSame([], $standIn->requests, (string) $at);
        }
    }

    public function testAMemberWrittenOrWrittenIntoByItsNameAsAnOffsetOrAPropertyIsSent(): void
    {
        // A member comes by reference, so that a write into it lands in the model: an append, an
        // element, or an element's member.
        $sam = static fn (): Model\CreateEnvelopeRecipientsInner => new Model\CreateEnvelopeRecipientsInner([
            'name' => 'Sam Okafor',
            'email' => 'sam.okafor@example.com',
        ]);
        $lease = static fn (): Model\CreateEnvelopeDocumentsInner => new Model\CreateEnvelopeDocumentsInner([
            'name' => 'Lease.pdf',
            'contentType' => 'application/pdf',
            'contentBase64' => 'JVBERi0xLjcK',
        ]);
        $writes = [
            'a member as an offset' => [static function (Model\CreateEnvelope $body): void {
                $body['routing'] = 'at_once';
            }, ['routing'], 'at_once'],
            'a member as a property' => [static function (Model\CreateEnvelope $body): void {
                $body->routing = 'at_once';
            }, ['routing'], 'at_once'],
            'an append as an offset' => [static function (Model\CreateEnvelope $body) use ($sam): void {
                $body['recipients'][] = $sam();
            }, ['recipients', 1, 'email'], 'sam.okafor@example.com'],
            'an append as a property' => [static function (Model\CreateEnvelope $body) use ($sam): void {
                $body->recipients[] = $sam();
            }, ['recipients', 1, 'email'], 'sam.okafor@example.com'],
            'an element as an offset' => [static function (Model\CreateEnvelope $body) use ($lease): void {
                $body['documents'][0] = $lease();
            }, ['documents', 0, 'name'], 'Lease.pdf'],
            'an element as a property' => [static function (Model\CreateEnvelope $body) use ($lease): void {
                $body->documents[0] = $lease();
            }, ['documents', 0, 'name'], 'Lease.pdf'],
            "an element's member as an offset" => [static function (Model\CreateEnvelope $body): void {
                $body['documents'][0]['name'] = 'Closing agreement, signed.pdf';
            }, ['documents', 0, 'name'], 'Closing agreement, signed.pdf'],
            "an element's member as a property" => [static function (Model\CreateEnvelope $body): void {
                $body->documents[0]['name'] = 'Closing agreement, signed.pdf';
            }, ['documents', 0, 'name'], 'Closing agreement, signed.pdf'],
        ];

        foreach ($writes as $way => [$write, $path, $value]) {
            $standIn = StandIn::answering(201, self::example('createEnvelope'));
            $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);
            $write($body);

            $standIn->client()->createEnvelope("member-$way", $body);

            $sent = self::sent($standIn, 0);
            foreach ($path as $step) {
                $sent = is_int($step) ? $sent[$step] : $sent->$step;
            }
            self::assertSame($value, $sent, $way);
        }
    }

    public function testAMemberIsReadAndAskedAfterByItsNameAndNoOtherNameIsSet(): void
    {
        // A member is read by its name, as an offset or as a property, as its getter reads it, and
        // isset() and empty() answer for it as for an array's element, set or unset either way; a
        // name that is none of the members is never set, and asking after it refuses nothing.
        $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);

        self::assertSame('in_order', $body['routing']);
        self::assertSame('in_order', $body->routing);
        self::assertTrue(isset($body['routing']));
        self::assertTrue(isset($body->routing));
        self::assertFalse(empty($body['routing']));
        self::assertFalse(empty($body->routing));
        self::assertTrue(isset($body['documents'][0]['name']));
        self::assertTrue(isset($body->documents[0]['name']));
        self::assertFalse(isset($body['routng']));
        self::assertFalse(isset($body->routng));
        self::assertTrue(empty($body['routng']));
        self::assertTrue(empty($body->routng));
        self::assertSame('at_once', $body['routng'] ?? 'at_once');
        self::assertSame('at_once', $body->routng ?? 'at_once');

        $unsets = [
            'as an offset' => static function (Model\CreateEnvelope $body): void {
                unset($body['routing']);
            },
            'as a property' => static function (Model\CreateEnvelope $body): void {
                unset($body->routing);
            },
        ];

        foreach ($unsets as $way => $unset) {
            $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);
            $unset($body);

            self::assertNull($body['routing'], $way);
            self::assertNull($body->routing, $way);
            self::assertFalse(isset($body['routing']), $way);
            self::assertFalse(isset($body->routing), $way);
            self::assertTrue(empty($body['routing']), $way);
            self::assertTrue(empty($body->routing), $way);
        }
    }

    public function testAMemberUnsetByItsNameAsAnOffsetOrAPropertyIsLeftOutOfTheRequest(): void
    {
        $unsets = [
            'as an offset' => static function (Model\CreateEnvelope $body): void {
                unset($body['routing']);
            },
            'as a property' => static function (Model\CreateEnvelope $body): void {
                unset($body->routing);
            },
        ];

        foreach ($unsets as $way => $unset) {
            $standIn = StandIn::answering(201, self::example('createEnvelope'));
            $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);
            $unset($body);

            $standIn->client()->createEnvelope("unset-$way", $body);

            self::assertFalse(property_exists(self::sent($standIn, 0), 'routing'), $way);
            self::assertNull($body->getRouting(), $way);
        }
    }

    public function testANullWrittenToAMemberThatMayBeNullIsSentUntilTheMemberIsUnset(): void
    {
        // As its setter and the constructor's array do, an offset and a property send a null written
        // to a member that may be null; unset, the member is left out of the request.
        $ways = [
            'as an offset' => [
                static function (Model\CreateEnvelopeFieldsInner $field): void {
                    $field['value'] = null;
                },
                static function (Model\CreateEnvelopeFieldsInner $field): void {
                    unset($field['value']);
                },
            ],
            'as a property' => [
                static function (Model\CreateEnvelopeFieldsInner $field): void {
                    $field->value = null;
                },
                static function (Model\CreateEnvelopeFieldsInner $field): void {
                    unset($field->value);
                },
            ],
        ];

        foreach ($ways as $way => [$write, $unset]) {
            $standIn = StandIn::answering(201, self::example('createEnvelope'));
            $client = $standIn->client();
            $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);

            $write($body->getFields()[0]);
            $client->createEnvelope("null-$way", $body);
            $unset($body->getFields()[0]);
            $client->createEnvelope("unset-$way", $body);

            self::assertTrue(property_exists(self::sent($standIn, 0)->fields[0], 'value'), $way);
            self::assertNull(self::sent($standIn, 0)->fields[0]->value, $way);
            self::assertFalse(property_exists(self::sent($standIn, 1)->fields[0], 'value'), $way);
        }
    }

    public function testASendOrAPrintLeavesEachElementOfAModelAsItWasWhateverRefersToIt(): void
    {
        // A variable may refer to an element of a model's array: the one a loop by reference leaves
        // behind, one taken by reference, or one of an array given to a setter. A send, json_encode
        // and echo read the element and leave it, and what refers to it, as they were. Each way
        // returns what refers to the element, so that it lives on past the way.
        $refer = [
            'a loop by reference, as an offset' => static function (Model\CreateEnvelope $body): array {
                foreach ($body['recipients'] as &$recipient) {
                }

                return [&$recipient];
            },
            'a loop by reference, as a property' => static function (Model\CreateEnvelope $body): array {
                foreach ($body->recipients as &$recipient) {
                }

                return [&$recipient];
            },
            'a reference, as an offset' => static function (Model\CreateEnvelope $body): array {
                $recipient = &$body['recipients'][0];

                return [&$recipient];
            },
            'a reference, as a property' => static function (Model\CreateEnvelope $body): array {
                $recipient = &$body->recipients[0];

                return [&$recipient];
            },
            'a setter, given an array with a reference' => static function (Model\CreateEnvelope $body): array {
                $recipients = $body->getRecipients();
                $recipient = &$recipients[0];
                $body->setRecipients($recipients);

                return [&$recipient];
            },
        ];
        $reads = [
            'a send' => static function (Model\CreateEnvelope $body): string {
                $standIn = StandIn::answering(201, self::example('createEnvelope'));
                $standIn->client()->createEnvelope('referred', $body);

                return (string) $standIn->requests[0]->getBody();
            },
            'json_encode' => static fn (Model\CreateEnvelope $body): string => json_encode($body, JSON_THROW_ON_ERROR),
            'echo' => static function (Model\CreateEnvelope $body): string {
                ob_start();
                echo $body;

                return (string) ob_get_clean();
            },
        ];

        foreach ($refer as $way => $referTo) {
            foreach ($reads as $use => $read) {
                $at = "$way, then $use";
                $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class);
                $held = $referTo($body);

                $written = json_decode($read($body), false, 512, JSON_THROW_ON_ERROR);

                self::assertSame('jordan.reyes@example.com', $written->recipients[0]->email, $at);
                $recipients = ['the element' => $body->getRecipients()[0], 'what refers to it' => $held[0]];
                foreach ($recipients as $which => $recipient) {
                    self::assertInstanceOf(Model\CreateEnvelopeRecipientsInner::class, $recipient, "$at: $which");
                    self::assertSame('jordan.reyes@example.com', $recipient->getEmail(), "$at: $which");
                }
            }
        }
    }

    public function testAnAnswerThatIsNoRefusalLeavesNothingButItsStatus(): void
    {
        $bodies = [
            '',
            'null',
            '[]',
            '{}',
            '<html>signature=example</html>',
            '{"message":"signature=example"}',
            '{"error":{"code":"signature=example"}}',
            '{"error":{"code":1,"message":true,"request_id":5}}',
            self::REFUSAL . ' signature=example',
        ];
        foreach ([301, 302, 304, 307, 400, 401, 404, 418, 429, 500, 502, 503] as $status) {
            foreach ($bodies as $body) {
                $standIn = StandIn::answering($status, $body, ['Location' => self::LOCATION]);

                $failure = self::failureOf(static fn () => $standIn->client()->getEnvelope(self::ID));

                self::assertSame("[$status]", $failure->getMessage(), $body);
                self::assertSame($status, $failure->getCode(), $body);
                self::assertNull($failure->getRefusal(), $body);
                self::assertNull($failure->getResponseBody(), $body);
                self::assertSame([], $failure->getResponseHeaders(), $body);
                self::assertNull($failure->getPrevious(), $body);
                // A whole dump holds the runner's own frames, so one status's answers are dumped.
                $shown = (string) $failure . ($status === 500 ? self::printed($failure) : '');
                self::assertStringNotContainsString('signature=example', $shown, $body);
            }
        }
    }

    public function testACallThatGetsNoAnswerFailsWithNoCodeAndNoKey(): void
    {
        $failures = [
            // As cURL's handler fails: a rejection that holds the request it was given.
            static fn (RequestInterface $sent) => new ConnectException('No answer.', $sent),
            static fn () => new \RuntimeException('No answer.'),
            static fn () => throw new \RuntimeException('No answer.'),
        ];
        foreach ($failures as $fail) {
            $standIn = new StandIn($fail);

            $failure = self::failureOf(static fn () => $standIn->client('example-key')->getEnvelope(self::ID));

            self::assertSame(0, $failure->getCode());
            self::assertNull($failure->getRefusal());
            self::assertNull($failure->getPrevious());
            self::assertStringContainsString('No answer.', $failure->getMessage());
            self::assertStringNotContainsString('example-key', (string) $failure . self::printed($failure));
        }
    }

    public function testAnAnswerThatCannotBeReadIsQuotedByNoError(): void
    {
        $envelope = self::example('getEnvelope');
        $answers = [
            'a page' => '<html>signature=example</html>',
            'nothing' => '',
            'null' => 'null',
            'a text' => '"signature=example"',
            'a list' => '[{"signature":"example"}]',
            'a member missing' => '{"signature":"example"}',
            'a time it is none' => self::with($envelope, static function (array &$members): void {
                $members['created_at'] = 'signature=example';
            }),
            'text after the JSON' => $envelope . ' signature=example',
        ];
        foreach ($answers as $name => $body) {
            $standIn = StandIn::answering(200, $body);

            $failure = self::failureOf(static fn () => $standIn->client()->getEnvelope(self::ID));

            self::assertSame(Messages::ANSWER_UNREADABLE, $failure->getMessage(), $name);
            self::assertSame(200, $failure->getCode(), $name);
            self::assertNull($failure->getResponseBody(), $name);
            self::assertSame([], $failure->getResponseHeaders(), $name);
            self::assertNull($failure->getPrevious(), $name);
            self::assertStringNotContainsString('signature=example', (string) $failure . self::printed($failure), $name);
        }
    }

    public function testAnAnswerThatGainsAMemberAndAValueIsRead(): void
    {
        // An answer the API gives after the SDK was made may hold a member, or a value of a set, the
        // SDK has never seen, and its models read past such a member: a model refuses a name only
        // where a caller uses it, and asked after, such a name is not set. Here the envelope gains
        // `starred`, and its recipient `locale`, and its status is one the SDK doesn't know.
        $gained = self::with(self::example('getEnvelope'), static function (array &$members): void {
            $members['starred'] = true;
            $members['recipients'][0]['locale'] = 'en-US';
            $members['status'] = 'archived';
        });
        $standIn = StandIn::answering(200, $gained);

        $envelope = $standIn->client()->getEnvelope(self::ID);

        self::assertSame('archived', $envelope->getStatus());
        self::assertSame('archived', $envelope['status']);
        self::assertSame('jordan.reyes@example.com', $envelope->getRecipients()[0]->getEmail());
        self::assertSame('jordan.reyes@example.com', $envelope['recipients'][0]['email']);
        self::assertSame('jordan.reyes@example.com', $envelope->recipients[0]->email);
        self::assertFalse(isset($envelope['starred']));
        self::assertFalse(isset($envelope->recipients[0]->locale));
    }

    public function testARoleAStatusAndAMemberOfAnApproversOrAHandOverAreRead(): void
    {
        $gained = self::with(self::example('getEnvelope'), static function (array &$members): void {
            $members['recipients'][0]['role'] = 'approver';
            $members['recipients'][0]['status'] = 'handed_off';
            $members['recipients'][0]['host_email'] = 'sam.okafor@example.com';
            $members['recipients'][0]['approved_at'] = '2026-12-10T21:12:04.000Z';
            $members['recipients'][0]['handed_off_at'] = '2026-12-10T21:13:04.000Z';
            $members['recipients'][0]['handed_off_to'] = self::ID;
        });
        $standIn = StandIn::answering(200, $gained);

        $recipient = $standIn->client()->getEnvelope(self::ID)->getRecipients()[0];

        self::assertSame('approver', $recipient->getRole());
        self::assertSame('handed_off', $recipient->getStatus());
        self::assertSame('sam.okafor@example.com', $recipient->getHostEmail());
        self::assertSame('2026-12-10T21:12:04+00:00', $recipient->getApprovedAt()?->format(\DateTimeInterface::ATOM));
        self::assertSame('2026-12-10T21:13:04+00:00', $recipient->getHandedOffAt()?->format(\DateTimeInterface::ATOM));
        self::assertSame(self::ID, $recipient->getHandedOffTo());
    }

    public function testARoleAStatusAFieldsKindAndAnErrorCodeAddedLaterAreRead(): void
    {
        // Each comes as the API writes it, a member beside it that the SDK has never seen.
        $envelope = self::with(self::example('getEnvelope'), static function (array &$members): void {
            $members['recipients'][0]['role'] = 'witness';
            $members['recipients'][0]['status'] = 'witnessed';
        });
        $signing = self::with(self::example('getSigningRequest'), static function (array &$members): void {
            $members['fields'][0]['kind'] = 'stamp';
            $members['fields'][0]['ink'] = 'blue';
            $members['filled'][0]['kind'] = 'stamp';
        });
        $refusal = '{"error":{"code":"license_required","message":"stand-in","request_id":"' . self::ID . '"}}';

        $recipient = StandIn::answering(200, $envelope)->client()->getEnvelope(self::ID)->getRecipients()[0];
        $request = StandIn::answering(200, $signing)->client(StandIn::TOKEN)->getSigningRequest(self::ID);
        $failure = self::failureOf(static fn () => StandIn::answering(403, $refusal)->client()->getEnvelope(self::ID));

        self::assertSame('witness', $recipient->getRole());
        self::assertSame('witnessed', $recipient->getStatus());
        self::assertSame('stamp', $request->getFields()[0]->getKind());
        self::assertSame('stamp', $request->getFilled()[0]->getKind());
        self::assertSame('license_required', $failure->getRefusal()?->getError()->getCode());
    }

    public function testWhatIsShownAsFilledInIsReadByItsKind(): void
    {
        $sha256 = str_repeat('a', 64);
        $values = [
            'text' => [['text' => '$250,000'], static fn (object $value) => $value->getText(), '$250,000'],
            'day' => [['day' => '2026-12-10'], static fn (object $value) => $value->getDay()?->format('Y-m-d'), '2026-12-10'],
            'checkbox' => [['checked' => false], static fn (object $value) => $value->getChecked(), false],
            'file' => [['name' => 'Insurance.pdf'], static fn (object $value) => $value->getName(), 'Insurance.pdf'],
            'mark' => [
                ['mark_sha256' => $sha256, 'signer' => ['name' => 'Jordan Reyes']],
                static fn (object $value) => [$value->getMarkSha256(), $value->getSigner()?->getName()],
                [$sha256, 'Jordan Reyes'],
            ],
        ];

        foreach ($values as $kind => [$members, $read, $expected]) {
            $value = self::filledValue(['kind' => $kind] + $members);

            self::assertSame($kind, $value->getKind());
            self::assertSame($expected, $read($value), $kind);
        }
    }

    public function testAKindOfFilledInValueAddedLaterIsHandedOnAsItCame(): void
    {
        // Its members, one a known kind has among them, are read by no getter: getAnswered holds
        // them, and json_encode writes each of them.
        $came = ['kind' => 'stamp', 'text' => 7, 'ink' => 'blue'];

        $value = self::filledValue($came);

        self::assertSame('stamp', $value->getKind());
        self::assertNull($value->getText());
        self::assertEquals((object) $came, $value->getAnswered());
        self::assertEquals((object) $came, json_decode(json_encode($value, JSON_THROW_ON_ERROR)));
    }

    public function testAMemberAddedLaterToAKnownKindOfFilledInValueIsKeptAsItCame(): void
    {
        $came = ['kind' => 'text', 'text' => '$250,000', 'ink' => 'blue'];

        $value = self::filledValue($came);

        self::assertSame('$250,000', $value->getText());
        self::assertEquals((object) $came, $value->getAnswered());
    }

    public function testAKnownKindOfFilledInValueWithoutItsOwnMembersIsRefused(): void
    {
        $values = [
            'no kind' => ['text' => '$250,000'],
            'a kind that is no text' => ['kind' => 7],
            'a text with none' => ['kind' => 'text'],
            'a day that is a word' => ['kind' => 'day', 'day' => 'tomorrow'],
            'a day its month lacks' => ['kind' => 'day', 'day' => '2026-02-31'],
            'a tick as a word' => ['kind' => 'checkbox', 'checked' => 'true'],
            'a mark with no signer' => ['kind' => 'mark', 'mark_sha256' => str_repeat('a', 64)],
        ];

        foreach ($values as $name => $value) {
            $failure = self::failureOf(static fn () => self::filledValue($value));

            self::assertSame(Messages::ANSWER_UNREADABLE, $failure->getMessage(), $name);
        }
    }

    public function testADeletedWebhookIsAnsweredByA204Alone(): void
    {
        $deleted = StandIn::answering(204, '');

        $deleted->client(StandIn::TOKEN)->deleteWebhook(self::ID);

        self::assertSame('DELETE', $deleted->requests[0]->getMethod());

        // A gateway's page at 200 is not taken for a deletion.
        foreach (['<html></html>', ''] as $body) {
            $failure = self::failureOf(static fn () => StandIn::answering(200, $body)->client(StandIn::TOKEN)->deleteWebhook(self::ID));

            self::assertSame(Messages::ANSWER_UNREADABLE, $failure->getMessage(), $body);
            self::assertSame(200, $failure->getCode(), $body);
        }
    }

    public function testASizePast32BitsIsRead(): void
    {
        $size = 5 << 30;
        $large = self::with(self::example('getSealedCopy'), static function (array &$members) use ($size): void {
            $members['size_bytes'] = $size;
        });
        $standIn = StandIn::answering(200, $large);

        self::assertSame($size, $standIn->client()->getSealedCopy(self::ID)->getSizeBytes());
    }

    public function testAnEnvelopeNotYetSealedOrSignedIsRead(): void
    {
        // A member that may be null comes as null until what it holds is made.
        $waiting = self::with(self::example('getEnvelope'), static function (array &$members): void {
            $members['status'] = 'sent';
            $members['sealed_copy'] = null;
            $members['seal_failure'] = null;
            $members['recipients'][0]['status'] = 'pending';
            $members['recipients'][0]['signed_at'] = null;
            $members['recipients'][0]['declined_at'] = null;
            $members['recipients'][0]['decline_reason'] = null;
        });
        $standIn = StandIn::answering(200, $waiting);

        $envelope = $standIn->client()->getEnvelope(self::ID);

        self::assertNull($envelope->getSealedCopy());
        self::assertNull($envelope->getSealFailure());
        self::assertNull($envelope->getRecipients()[0]->getSignedAt());
        self::assertNull($envelope->getRecipients()[0]->getDeclinedAt());
        self::assertNull($envelope->getRecipients()[0]->getDeclineReason());
    }

    public function testAPageWithNoCursorsIsRead(): void
    {
        $only = self::with(self::example('listEnvelopes'), static function (array &$members): void {
            $members['next_cursor'] = null;
            $members['previous_cursor'] = null;
            $members['data'][0]['declined_by'] = null;
        });
        $standIn = StandIn::answering(200, $only);

        $page = $standIn->client()->listEnvelopes();

        self::assertNull($page->getNextCursor());
        self::assertNull($page->getPreviousCursor());
        self::assertNull($page->getData()[0]->getDeclinedBy());
    }

    public function testAnAnswerLackingAMemberThatMayBeNullIsRefused(): void
    {
        // A member that may be null still comes: one that doesn't come is a sign of another answer.
        $unsealed = static function (array &$members): void {
            unset($members['sealed_copy']);
        };
        $unsigned = static function (array &$members): void {
            unset($members['recipients'][0]['signed_at']);
        };
        foreach ([$unsealed, $unsigned] as $change) {
            $standIn = StandIn::answering(200, self::with(self::example('getEnvelope'), $change));

            $failure = self::failureOf(static fn () => $standIn->client()->getEnvelope(self::ID));

            self::assertSame(Messages::ANSWER_UNREADABLE, $failure->getMessage());
        }

        self::assertSame(["'sealedCopy' is missing"], self::envelopeWith($unsealed)->listInvalidProperties());
        self::assertSame(
            ["'signedAt' is missing"],
            self::envelopeWith($unsigned)->getRecipients()[0]->listInvalidProperties(),
        );
    }

    public function testAnAnswerWithNoValueForAMemberThatCantBeNullIsRefused(): void
    {
        $nulled = static function (array &$members): void {
            $members['title'] = null;
        };
        $removed = static function (array &$members): void {
            unset($members['title']);
        };
        foreach ([$nulled, $removed] as $change) {
            $standIn = StandIn::answering(200, self::with(self::example('getEnvelope'), $change));

            $failure = self::failureOf(static fn () => $standIn->client()->getEnvelope(self::ID));

            self::assertSame(Messages::ANSWER_UNREADABLE, $failure->getMessage());
            self::assertSame(["'title' can't be null"], self::envelopeWith($change)->listInvalidProperties());
        }
    }

    public function testAnAnswerWithAMemberOfAnotherTypeIsRefused(): void
    {
        // The generator's reader alone reads each as a value: "2048" as a size, "false" as true,
        // "tomorrow" as a time, February 31 as March 3, 5 as a title, a text of JSON as a model and
        // a null as a recipient.
        $changes = [
            'a size as text' => ['getEnvelope', static function (array &$members): void {
                $members['documents'][0]['size_bytes'] = '2048';
            }],
            'false as text' => ['listEnvelopes', static function (array &$members): void {
                $members['has_more'] = 'false';
            }],
            'a time as a word' => ['getEnvelope', static function (array &$members): void {
                $members['created_at'] = 'tomorrow';
            }],
            'a day its month lacks' => ['getEnvelope', static function (array &$members): void {
                $members['expires_at'] = '2026-02-31T00:00:00Z';
            }],
            'a title as a number' => ['getEnvelope', static function (array &$members): void {
                $members['title'] = 5;
            }],
            'a model as a text of JSON' => ['getEnvelope', static function (array &$members): void {
                $members['sealed_copy'] = json_encode($members['sealed_copy'], JSON_THROW_ON_ERROR);
            }],
            'a null in a list' => ['getEnvelope', static function (array &$members): void {
                $members['recipients'][] = null;
            }],
        ];
        $calls = [
            'getEnvelope' => static fn (XipSign $client) => $client->getEnvelope(self::ID),
            'listEnvelopes' => static fn (XipSign $client) => $client->listEnvelopes(),
        ];
        foreach ($changes as $name => [$operation, $change]) {
            $standIn = StandIn::answering(200, self::with(self::example($operation), $change));

            $failure = self::failureOf(static fn () => $calls[$operation]($standIn->client()));

            self::assertSame(Messages::ANSWER_UNREADABLE, $failure->getMessage(), $name);
            self::assertSame(200, $failure->getCode(), $name);
        }
    }

    public function testAnIdThatWouldAskAnotherRouteIsRefusedBeforeItIsSent(): void
    {
        // curl squashes a dot segment, so an id of "." or ".." asks another route, and an empty one
        // asks the list.
        $calls = [
            'getEnvelope' => static fn (XipSign $client, ?string $id) => $client->getEnvelope($id),
            'getSealedCopy' => static fn (XipSign $client, ?string $id) => $client->getSealedCopy($id),
            'voidEnvelope' => static fn (XipSign $client, ?string $id) => $client->voidEnvelope($id, 'void-1'),
            'createSigningSession' => static fn (XipSign $client, ?string $id) => $client->createSigningSession(
                $id,
                'session-1',
                self::bodyOf('createSigningSession', Model\CreateSigningSession::class),
            ),
            'createEnvelopeFromTemplate' => static fn (XipSign $client, ?string $id) => $client->createEnvelopeFromTemplate(
                $id,
                'template-1',
                self::bodyOf('createEnvelopeFromTemplate', Model\CreateEnvelopeFromTemplate::class),
            ),
            'getSigningRequest' => static fn (XipSign $client, ?string $id) => $client->getSigningRequest($id),
            'signSigningRequest' => static fn (XipSign $client, ?string $id) => $client->signSigningRequest(
                $id,
                'sign-1',
                self::bodyOf('signSigningRequest', Model\SignSigningRequest::class),
            ),
            'deleteWebhook' => static fn (XipSign $client, ?string $id) => $client->deleteWebhook($id),
        ];
        foreach ($calls as $operation => $call) {
            foreach (['', '.', '..', null] as $id) {
                $standIn = StandIn::answering(200, self::example('getEnvelope'));
                try {
                    $call($standIn->client(), $id);
                    self::fail("$operation took " . var_export($id, true) . '.');
                } catch (\InvalidArgumentException $refused) {
                    self::assertSame("$operation needs an id.", $refused->getMessage());
                }
                self::assertSame([], $standIn->requests, $operation);
            }
        }

        $standIn = StandIn::answering(200, self::example('getEnvelope'));
        $standIn->client()->getEnvelope('...');
        self::assertSame('/envelopes/...', $standIn->requests[0]->getUri()->getPath());
    }

    public function testARecipientIsSentAsASignerUnlessSetToApproveOrToGetACopy(): void
    {
        $signer = static fn () => new Model\CreateEnvelopeRecipientsInner([
            'name' => 'Jordan Reyes',
            'email' => 'jordan.reyes@example.com',
        ]);
        $roles = [
            'signer' => $signer(),
            'approver' => $signer()->setRole('approver'),
            'copy' => $signer()->setRole('copy'),
        ];
        foreach ($roles as $role => $recipient) {
            $standIn = StandIn::answering(201, self::example('createEnvelope'));
            $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class)->setRecipients([$recipient]);

            $standIn->client()->createEnvelope("role-$role", $body);

            self::assertSame($role, self::sent($standIn, 0)->recipients[0]->role);
        }
    }

    public function testARecipientsHostIsSent(): void
    {
        $standIn = StandIn::answering(201, self::example('createEnvelope'));
        $body = self::bodyOf('createEnvelope', Model\CreateEnvelope::class)->setRecipients([
            new Model\CreateEnvelopeRecipientsInner([
                'name' => 'Jordan Reyes',
                'email' => 'jordan.reyes@example.com',
                'hostEmail' => 'sam.okafor@example.com',
            ]),
        ]);

        $standIn->client()->createEnvelope('hosted-1', $body);

        self::assertSame('sam.okafor@example.com', self::sent($standIn, 0)->recipients[0]->host_email);
    }

    public function testTheAddressesAnAnswerHoldsPrintAsAStar(): void
    {
        $sealed = StandIn::answering(200, self::example('getSealedCopy'))->client()->getSealedCopy(self::ID);
        $session = StandIn::answering(201, self::example('createSigningSession'))->client()->createSigningSession(
            self::ID,
            'session-1',
            self::bodyOf('createSigningSession', Model\CreateSigningSession::class),
        );
        $draft = StandIn::answering(201, self::example('createDraft'))->client()->createDraft(
            'draft-1',
            self::bodyOf('createDraft', Model\CreateDraft::class),
        );

        $signing = StandIn::answering(200, self::example('getSigningRequest'))->client(StandIn::TOKEN)->getSigningRequest(self::ID);
        $webhook = StandIn::answering(201, self::example('createWebhook'))->client(StandIn::TOKEN)->createWebhook(
            'webhook-1',
            self::bodyOf('createWebhook', Model\CreateWebhook::class),
        );

        // A signing request's document's address is held two models down, and a new webhook's secret
        // is a credential as they are.
        foreach (
            [
                'the sealed copy' => ['url', $sealed, $sealed->getUrl()],
                'the signing session' => ['embed_url', $session, $session->getEmbedUrl()],
                'the draft' => ['prepare_url', $draft, $draft->getPrepareUrl()],
                "a signing request's document" => ['url', $signing, $signing->getDocuments()[0]->getLink()->getUrl()],
                "a signing request's one document" => ['url', $signing->getDocuments()[0], $signing->getDocuments()[0]->getLink()->getUrl()],
                "a signing request's document's link" => ['url', $signing->getDocuments()[0]->getLink(), $signing->getDocuments()[0]->getLink()->getUrl()],
                'a new webhook' => ['secret', $webhook, $webhook->getSecret()],
            ] as $name => [$member, $model, $credential]
        ) {
            self::assertNotEmpty($credential, $name);
            $shown = $model . self::printed($model) . self::printed([$model])
                . var_export($model, true) . var_export([$model], true) . print_r((array) $model, true);
            self::assertStringNotContainsString($credential, $shown, $name);
            self::assertStringNotContainsString(str_replace('/', '\/', $credential), $shown, $name);
            self::assertStringContainsString("\"$member\": \"*\"", (string) $model, $name);
            self::assertStringContainsString("[$member] => *", print_r($model, true), $name);
            self::assertStringContainsString(str_replace('/', '\/', $credential), json_encode($model, JSON_THROW_ON_ERROR), $name);
            // serialize keeps it, and what comes back hides it as before.
            $back = unserialize(serialize($model));
            self::assertEquals($model, $back, $name);
            self::assertStringContainsString(str_replace('/', '\/', $credential), json_encode($back, JSON_THROW_ON_ERROR), $name);
            self::assertStringNotContainsString($credential, $back . self::printed($back) . var_export($back, true), $name);
        }

        // It is read by its offset and its property as by its getter.
        self::assertSame($sealed->getUrl(), $sealed['url']);
        self::assertSame($webhook->getSecret(), $webhook->secret);

        // A write into what a credential's property or offset answers reaches nothing, whether the
        // model holds one or not.
        foreach ([$session, new Model\SigningSession()] as $model) {
            $held = $model->getEmbedUrl();
            $taken = &$model->embedUrl;
            $taken = 'https://example.com/taken';
            $offset = &$model['embedUrl'];
            $offset = 'https://example.com/taken';
            self::assertSame($held, $model->getEmbedUrl());
            unset($taken, $offset);
        }

        // Where a webhook is sent is no credential.
        self::assertStringContainsString('[url] => https://hooks.example-app.com/xipsign', print_r($webhook, true));
    }

    public function testACredentialGivenToAModelStaysOutOfATrace(): void
    {
        $secret = 'whsec_' . base64_encode(str_repeat('k', 32));
        $webhook = new Model\WebhookCreated();

        // A member's name that is none of the model's is refused, and the trace of the refusal holds
        // no value given beside it.
        foreach (
            [
                'the constructor' => static fn (): mixed => new Model\WebhookCreated(['secret' => $secret, 'secrets' => 1]),
                'an offset' => static function () use ($webhook, $secret): void {
                    $webhook['secrets'] = $secret;
                },
                'a property' => static function () use ($webhook, $secret): void {
                    $webhook->secrets = $secret;
                },
            ] as $name => $give
        ) {
            try {
                $give();
                self::fail("$name took a name that is none of the members.");
            } catch (\InvalidArgumentException $refused) {
                $arguments = [];
                foreach ($refused->getTrace() as $frame) {
                    if (($frame['class'] ?? '') === Model\WebhookCreated::class) {
                        array_push($arguments, ...($frame['args'] ?? []));
                    }
                }
                self::assertNotEmpty($arguments, $name);
                self::assertStringNotContainsString($secret, var_export($arguments, true), $name);
            }
        }
    }

    public function testAnAnswerWithNoAddressPrintsItAsNull(): void
    {
        $ended = self::with(self::example('createSigningSession'), static function (array &$members): void {
            $members['embed_url'] = null;
        });
        $standIn = StandIn::answering(201, $ended);

        $session = $standIn->client()->createSigningSession(
            self::ID,
            'session-1',
            self::bodyOf('createSigningSession', Model\CreateSigningSession::class),
        );

        self::assertNull($session->getEmbedUrl());
        self::assertStringContainsString('"embed_url": null', (string) $session);
    }
}
