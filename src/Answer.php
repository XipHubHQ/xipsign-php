<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

use XipHub\XipSign\Sdk\Model\ModelInterface;

/**
 * Reads a body as the model it is: a call's answer, a refusal, or a webhook's event. Each model it
 * builds, nested ones among them, holds its required members, so that a body of another shape reads
 * as none rather than as a value.
 *
 * @internal
 */
final class Answer
{
    /**
     * The model of the class named that a body reads as, or null where it reads as none: where it
     * isn't a JSON object, or a model it builds lacks a required member.
     */
    public static function read(#[\SensitiveParameter] string $body, string $class): ?ModelInterface
    {
        try {
            $answer = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
            $read = $answer instanceof \stdClass ? ObjectSerializer::deserialize($answer, $class, []) : null;
        } catch (\Throwable) {
            return null;
        }

        return $read instanceof ModelInterface && self::whole($read) ? $read : null;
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
