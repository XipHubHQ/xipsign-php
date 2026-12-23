<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests\Support;

use GuzzleHttp\Psr7\Uri;
use Psr\Http\Message\RequestInterface;

/**
 * Reads what the SDK sends and is answered against the API's document, openapi.json, as the
 * repository holds it: the operation a request is, and each thing in it the document refuses, from
 * its address, its key and its version to each parameter and its body; and what in an answer or an
 * event's body the document's schema refuses. It reads the schema keywords the document uses, and
 * refuses a schema with one it doesn't read, so that a document that comes to say more than this
 * reads fails the specs rather than passing unread.
 */
final class Contract
{
    // The keywords that describe a value without constraining it.
    private const ANNOTATIONS = ['description', 'title', 'default', 'examples', 'format', 'contentEncoding'];
    private const METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];

    /** The document's info.version, the version of the API it is. */
    public readonly string $version;

    /** @var list<array<string, mixed>> The document's operations, by their paths in order. */
    public array $operations = [];

    /** @var array<string, \stdClass> The schema of the body each event posts, by the event's name. */
    public array $webhooks = [];

    /** @var array<string, string> The example of each of those bodies, by the event's name. */
    public array $webhookExamples = [];

    private readonly \stdClass $raw;
    private readonly Uri $server;

    public static function load(): self
    {
        $document = (string) file_get_contents(__DIR__ . '/../../openapi.json');

        return new self(json_decode($document, false, 512, JSON_THROW_ON_ERROR));
    }

    private function __construct(\stdClass $raw)
    {
        $this->raw = $raw;
        $this->version = $raw->info->version;
        $this->server = new Uri($raw->servers[0]->url);
        $paths = (array) $raw->paths;
        ksort($paths, SORT_STRING);
        foreach ($paths as $route => $item) {
            foreach (self::METHODS as $method) {
                if (isset($item->{$method})) {
                    $this->operations[] = $this->operation((string) $route, $method, $item, $item->{$method});
                }
            }
        }
        $webhooks = (array) ($raw->webhooks ?? []);
        ksort($webhooks, SORT_STRING);
        foreach ($webhooks as $name => $hook) {
            $this->webhooks[$name] = $this->bodySchema($hook->post);
            $this->webhookExamples[$name] = $this->example($hook->post->requestBody);
        }
    }

    /**
     * The operations the SDK offers: each one an org's API key calls, or a connected app's access
     * token, by the document's security.
     *
     * @return list<array<string, mixed>>
     */
    public function offered(): array
    {
        return array_values(array_filter(
            $this->operations,
            static fn (array $operation) => $operation['takesKey'] || $operation['takesToken'],
        ));
    }

    /**
     * Reads a request against the document, $version the version its Xip-Version must name: the
     * operation's id, and what the document refuses, nothing where it fits.
     *
     * @return array{string, list<string>}
     */
    public function readRequest(RequestInterface $request, string $version): array
    {
        $values = [];
        $operation = $this->find($request, $values);
        if ($operation === null) {
            return ['', ["{$request->getMethod()} {$request->getUri()} is no operation of the document"]];
        }
        $refused = [];
        $keys = $request->getHeader('Authorization');
        if (count($keys) !== 1 || preg_match('/^Bearer \S+$/D', $keys[0]) !== 1) {
            $refused[] = 'Authorization is not one bearer key';
        }
        if ($request->getHeader('Xip-Version') !== [$version]) {
            $refused[] = "Xip-Version is not $version";
        }

        $query = [];
        if ($request->getUri()->getQuery() !== '') {
            foreach (explode('&', $request->getUri()->getQuery()) as $pair) {
                $sides = explode('=', $pair, 2);
                $query[urldecode($sides[0])][] = urldecode($sides[1] ?? '');
            }
        }
        $takes = [];
        foreach ($operation['parameters'] as $parameter) {
            $name = $parameter->name;
            $given = [];
            if ($parameter->in === 'query') {
                $takes[] = $name;
                $given = $query[$name] ?? [];
            } elseif ($parameter->in === 'header') {
                $given = $request->getHeader($name);
            } elseif ($parameter->in === 'path' && isset($values[$name])) {
                $given = [$values[$name]];
            }
            $at = "{$parameter->in} $name";
            if ($given === []) {
                if ($parameter->required ?? false) {
                    $refused[] = "$at is missing";
                }
            } elseif (count($given) > 1) {
                $refused[] = "$at is sent " . count($given) . ' times';
            } else {
                array_push($refused, ...$this->checkText($parameter->schema, $given[0], $at));
            }
        }
        foreach (array_keys($query) as $name) {
            if (!in_array((string) $name, $takes, true)) {
                $refused[] = "query $name is no parameter of {$operation['id']}";
            }
        }

        $body = (string) $request->getBody();
        if ($operation['body'] !== null) {
            if (!str_starts_with($request->getHeaderLine('Content-Type'), 'application/json')) {
                $refused[] = 'the body is not sent as JSON';
            }
            [$read, $value] = self::parsed($body);
            if ($read) {
                array_push($refused, ...$this->check($operation['body'], $value, 'body'));
            } else {
                $refused[] = 'the body is no JSON';
            }
        } elseif ($body !== '') {
            $refused[] = 'a body the operation takes none of';
        }

        return [$operation['id'], $refused];
    }

    /**
     * Reads an answer against the document: what in it the operation's answer for its status refuses.
     * An empty body is an answer that carries none.
     *
     * @return list<string>
     */
    public function readAnswer(array $operation, int $status, string $body): array
    {
        $answer = $operation['responses']->{$status} ?? null;
        if ($answer === null) {
            return ["{$operation['id']} gives no $status"];
        }
        $content = $this->resolve($answer)->content ?? null;
        if ($content === null) {
            return $body === '' ? [] : ["{$operation['id']} carries no body"];
        }
        [$read, $value] = self::parsed($body);
        if (!$read) {
            return ["{$operation['id']}'s answer is no JSON"];
        }

        return $this->check($content->{'application/json'}->schema, $value, 'answer');
    }

    /** What the operation's Xip-Version parameter refuses in $version. */
    public function versionRefused(array $operation, string $version): array
    {
        $parameter = $operation['parameters']['header:Xip-Version'] ?? null;
        if ($parameter === null) {
            return ["{$operation['id']} takes no Xip-Version"];
        }

        return $this->checkText($parameter->schema, $version, 'header Xip-Version');
    }

    /**
     * What the schema refuses in $value, each at its place from $at; none where it fits.
     *
     * @return list<string>
     */
    public function check(\stdClass $schema, mixed $value, string $at): array
    {
        $refused = [];
        $rules = (array) $schema;
        ksort($rules, SORT_STRING);
        foreach ($rules as $keyword => $rule) {
            switch ($keyword) {
                case '$ref':
                    array_push($refused, ...$this->check($this->pointer($rule), $value, $at));
                    break;
                case 'type':
                    if (!self::hasType($rule, $value)) {
                        $refused[] = "$at is not of the type " . self::written($rule);
                    }
                    break;
                case 'enum':
                    if (!in_array(self::written($value), array_map(self::written(...), $rule), true)) {
                        $refused[] = "$at is " . self::written($value) . ', none of ' . self::written($rule);
                    }
                    break;
                case 'const':
                    if (self::written($value) !== self::written($rule)) {
                        $refused[] = "$at is " . self::written($value) . ', not ' . self::written($rule);
                    }
                    break;
                case 'minLength':
                case 'maxLength':
                    if (is_string($value)) {
                        $length = mb_strlen($value, 'UTF-8');
                        if ($keyword === 'minLength' ? $length < $rule : $length > $rule) {
                            $refused[] = "$at is past its $keyword of $rule";
                        }
                    }
                    break;
                case 'pattern':
                    if (is_string($value) && preg_match('~' . str_replace('~', '\~', $rule) . '~Du', $value) !== 1) {
                        $refused[] = "$at is not of the pattern " . self::written($rule);
                    }
                    break;
                case 'minimum':
                case 'maximum':
                case 'exclusiveMinimum':
                    if (is_int($value) || is_float($value)) {
                        if (
                            ($keyword === 'minimum' && $value < $rule)
                            || ($keyword === 'maximum' && $value > $rule)
                            || ($keyword === 'exclusiveMinimum' && $value <= $rule)
                        ) {
                            $refused[] = "$at is past its $keyword of $rule";
                        }
                    }
                    break;
                case 'minItems':
                case 'maxItems':
                    if (is_array($value)) {
                        if ($keyword === 'minItems' ? count($value) < $rule : count($value) > $rule) {
                            $refused[] = "$at is past its $keyword of $rule";
                        }
                    }
                    break;
                case 'items':
                    if (is_array($value)) {
                        foreach ($value as $index => $item) {
                            array_push($refused, ...$this->check($rule, $item, "{$at}[$index]"));
                        }
                    }
                    break;
                case 'properties':
                    if ($value instanceof \stdClass) {
                        $members = (array) $rule;
                        ksort($members, SORT_STRING);
                        foreach ($members as $name => $member) {
                            if (property_exists($value, (string) $name)) {
                                array_push($refused, ...$this->check($member, $value->{$name}, "$at.$name"));
                            }
                        }
                    }
                    break;
                case 'required':
                    if ($value instanceof \stdClass) {
                        foreach ($rule as $name) {
                            if (!property_exists($value, $name)) {
                                $refused[] = "$at.$name is missing";
                            }
                        }
                    }
                    break;
                case 'additionalProperties':
                    if ($value instanceof \stdClass) {
                        $members = (array) $value;
                        ksort($members, SORT_STRING);
                        foreach ($members as $name => $member) {
                            if (isset($schema->properties) && property_exists($schema->properties, (string) $name)) {
                                continue;
                            }
                            if ($rule instanceof \stdClass) {
                                array_push($refused, ...$this->check($rule, $member, "$at.$name"));
                            } elseif ($rule === false) {
                                $refused[] = "$at.$name is no member it takes";
                            }
                        }
                    }
                    break;
                case 'propertyNames':
                    if ($value instanceof \stdClass) {
                        foreach (array_keys((array) $value) as $name) {
                            array_push($refused, ...$this->check($rule, (string) $name, "$at name $name"));
                        }
                    }
                    break;
                case 'anyOf':
                case 'oneOf':
                    $fits = 0;
                    foreach ($rule as $member) {
                        $fits += $this->check($member, $value, $at) === [] ? 1 : 0;
                    }
                    if ($keyword === 'anyOf' ? $fits === 0 : $fits !== 1) {
                        $refused[] = "$at fits $fits of its $keyword";
                    }
                    break;
                default:
                    if (!in_array($keyword, self::ANNOTATIONS, true)) {
                        $refused[] = "$at: the contract reads no $keyword, which its schema gives";
                    }
            }
        }

        return $refused;
    }

    // A parameter's text, read as its schema's type, against the schema.
    private function checkText(\stdClass $schema, string $text, string $at): array
    {
        if (($this->resolve($schema)->type ?? null) === 'integer') {
            if (preg_match('/^-?[0-9]+$/D', $text) !== 1) {
                return ["$at is $text, no integer"];
            }

            return $this->check($schema, (int) $text, $at);
        }

        return $this->check($schema, $text, $at);
    }

    private function operation(string $route, string $method, \stdClass $item, \stdClass $entry): array
    {
        $security = $entry->security ?? $this->raw->security ?? [];
        $parameters = [];
        foreach ([$item, $entry] as $owner) {
            foreach ($owner->parameters ?? [] as $value) {
                $parameter = $this->resolve($value);
                $parameters["{$parameter->in}:{$parameter->name}"] = $parameter;
            }
        }
        $statuses = array_map(strval(...), array_keys((array) $entry->responses));
        sort($statuses, SORT_STRING);
        $success = 0;
        foreach ($statuses as $status) {
            if (preg_match('/^[23][0-9]{2}$/D', $status) === 1) {
                $success = (int) $status;
                break;
            }
        }
        $answer = $this->resolve($entry->responses->{$success});

        // The path on the document's server, each {name} in it a segment of its own.
        preg_match_all('/\{([^}]+)\}/', $route, $names);
        $parts = preg_split('/\{[^}]+\}/', $this->server->getPath() . $route);
        $pattern = '#^' . implode('([^/]+)', array_map(
            static fn (string $part) => preg_quote($part, '#'),
            $parts,
        )) . '$#D';

        return [
            'id' => $entry->operationId,
            'method' => strtoupper($method),
            'path' => $route,
            'takesKey' => self::written($security) === '[{"bearerAuth":[]}]',
            'takesToken' => self::written($security) === '[{"appToken":[]}]',
            'parameters' => $parameters,
            'names' => $names[1],
            'pattern' => $pattern,
            'body' => isset($entry->requestBody) ? $this->bodySchema($entry) : null,
            'requestExample' => isset($entry->requestBody) ? $this->example($entry->requestBody) : '',
            'responses' => $entry->responses,
            'success' => $success,
            'type' => (string) (array_keys((array) ($answer->content ?? new \stdClass()))[0] ?? ''),
            'example' => $this->example($entry->responses->{$success}),
        ];
    }

    // The example an answer or a body gives: a text as it is, any other value as the JSON it writes.
    private function example(\stdClass $holder): string
    {
        $content = (array) ($this->resolve($holder)->content ?? new \stdClass());
        ksort($content, SORT_STRING);
        foreach ($content as $media) {
            if (property_exists($media, 'example')) {
                return is_string($media->example) ? $media->example : self::written($media->example);
            }
        }

        return '';
    }

    private function bodySchema(\stdClass $entry): \stdClass
    {
        $media = $this->resolve($entry->requestBody)->content->{'application/json'} ?? null;
        if ($media === null) {
            throw new \UnexpectedValueException('A body in openapi.json is not JSON.');
        }

        return $media->schema;
    }

    // The object a $ref names, if the value holds one, or the value.
    private function resolve(\stdClass $value): \stdClass
    {
        while (isset($value->{'$ref'})) {
            $value = $this->pointer($value->{'$ref'});
        }

        return $value;
    }

    private function pointer(string $ref): \stdClass
    {
        $found = str_starts_with($ref, '#/') ? $this->raw : null;
        foreach (explode('/', substr($ref, 2)) as $segment) {
            $found = $found?->{str_replace(['~1', '~0'], ['/', '~'], $segment)} ?? null;
        }
        if (!$found instanceof \stdClass) {
            throw new \UnexpectedValueException("$ref names nothing in the document");
        }

        return $found;
    }

    private function find(RequestInterface $request, array &$values): ?array
    {
        $to = $request->getUri();
        if (
            $to->getScheme() !== $this->server->getScheme()
            || $to->getAuthority() !== $this->server->getAuthority()
        ) {
            return null;
        }
        foreach ($this->operations as $operation) {
            if (
                $operation['method'] === $request->getMethod()
                && preg_match($operation['pattern'], $to->getPath(), $match) === 1
            ) {
                foreach ($operation['names'] as $index => $name) {
                    $values[$name] = rawurldecode($match[$index + 1]);
                }

                return $operation;
            }
        }

        return null;
    }

    private static function written(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    // Whether a text is JSON, and the value it reads as.
    private static function parsed(string $text): array
    {
        try {
            return [true, json_decode($text, false, 512, JSON_THROW_ON_ERROR)];
        } catch (\JsonException) {
            return [false, null];
        }
    }

    private static function hasType(mixed $rule, mixed $value): bool
    {
        foreach ((array) $rule as $name) {
            $is = match ($name) {
                'null' => $value === null,
                'boolean' => is_bool($value),
                'string' => is_string($value),
                'number' => is_int($value) || is_float($value),
                'integer' => is_int($value) || (is_float($value) && floor($value) === $value),
                'array' => is_array($value),
                'object' => $value instanceof \stdClass,
                default => false,
            };
            if ($is) {
                return true;
            }
        }

        return false;
    }
}
