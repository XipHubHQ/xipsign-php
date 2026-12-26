<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use XipHub\XipSign\Sdk\Model\ModelInterface;

/**
 * Reads a body as the model it is: a call's answer, a refusal, or a webhook's event. The body is a
 * JSON object; each member it holds that a model names, a nested model's among them, is null or of
 * the JSON type the model gives it, and each item of a list is of the list's, a time being RFC
 * 3339's date-time as the API's document has it and a day its full-date; and each model it builds
 * holds its required members. A value that is one of several kinds is held to its kind: a known
 * kind to its own members, and a kind added later to no other than the kind. A body of another shape
 * reads as none rather than as a value, where the generator's reader alone would read "false" as
 * true and "tomorrow" as a time.
 *
 * @internal
 */
final class Answer
{
    // RFC 3339's date-time as the API's document's pattern for a time has it: its T and Z in
    // capitals, each field in its range, and no leap second. Whether its day is one its month has is
    // read apart.
    private const DATE_TIME = '/\A[0-9]{4}-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])'
        . 'T(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9](?:\.[0-9]+)?'
        . '(?:Z|[+-](?:[01][0-9]|2[0-3]):[0-5][0-9])\z/';

    /**
     * The model of the class named that a body reads as, or null where it reads as none: where it
     * isn't a JSON object, a member it holds isn't of the type its model gives it, or a model it
     * builds lacks a required member.
     */
    public static function read(#[\SensitiveParameter] string $body, string $class): ?ModelInterface
    {
        try {
            $answer = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
            $read = self::typed($answer, $class, null) ? ObjectSerializer::deserialize($answer, $class, []) : null;
        } catch (\Throwable) {
            return null;
        }

        return $read instanceof ModelInterface && self::whole($read) ? $read : null;
    }

    // Whether a value as JSON gives it is of the type a model names, in the format it names: each
    // item of a list of the list's, and each member of a model's object of the type it gives it. Any
    // other type is none, and so is a time in a format other than date-time and date.
    private static function typed(mixed $value, string $type, ?string $format): bool
    {
        if (str_ends_with($type, '[]')) {
            if (!is_array($value)) {
                return false;
            }
            foreach ($value as $item) {
                if (!self::typed($item, substr($type, 0, -2), $format)) {
                    return false;
                }
            }

            return true;
        }

        return match ($type) {
            'string' => is_string($value),
            'int' => is_int($value),
            'float' => is_int($value) || is_float($value),
            'bool' => is_bool($value),
            'object' => $value instanceof \stdClass,
            'mixed' => true,
            '\DateTime' => is_string($value) && match ($format) {
                'date-time' => self::dateTime($value),
                'date' => self::day($value),
                default => false,
            },
            default => $value instanceof \stdClass
                && is_a($type, ModelInterface::class, true)
                && self::members($value, $type),
        };
    }

    // Whether each member an object holds that a model names is null or of the type the model gives
    // it. Whether a null is taken is the model's, which whole() asks. A value of one of several kinds
    // holds each of its kind's members, and no other but its kind is read.
    private static function members(\stdClass $object, string $class): bool
    {
        $names = $class::attributeMap();
        $formats = $class::openAPIFormats();
        $types = $class::openAPITypes();
        if (method_exists($class, 'kinds')) {
            $kind = $object->kind ?? null;
            if (!is_string($kind)) {
                return false;
            }
            $own = $class::kinds()[$kind] ?? [];
            foreach ($own as $name) {
                if (!isset($object->{$name})) {
                    return false;
                }
            }
            $types = array_filter(
                $types,
                static fn (string $property): bool => in_array($names[$property], ['kind', ...$own], true),
                ARRAY_FILTER_USE_KEY,
            );
        }
        foreach ($types as $property => $type) {
            $name = $names[$property];
            if (
                property_exists($object, $name)
                && $object->{$name} !== null
                && !self::typed($object->{$name}, $type, $formats[$property])
            ) {
                return false;
            }
        }

        return true;
    }

    // Whether a text is RFC 3339's date-time as the API's document has it, its day one its month has.
    private static function dateTime(string $text): bool
    {
        return preg_match(self::DATE_TIME, $text) === 1 && self::day(substr($text, 0, 10));
    }

    // Whether a text is a day its month has, as 2026-12-10 is: PHP reads a day past its month's last
    // as one of the next month.
    private static function day(string $text): bool
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $text);

        return $day !== false && $day->format('Y-m-d') === $text;
    }

    // Whether each model a value holds, the value among them, holds its required members.
    private static function whole(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $held) {
                if (!self::whole($held)) {
                    return false;
                }
            }

            return true;
        }
        if (!$value instanceof ModelInterface) {
            return true;
        }
        if (!$value->valid()) {
            return false;
        }
        foreach ($value::getters() as $getter) {
            if (!self::whole($value->$getter())) {
                return false;
            }
        }

        return true;
    }
}
