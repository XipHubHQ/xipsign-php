<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * A value that is one of several kinds, each with members of its own, as what a signing request
 * shows as filled in is. Answer.php holds a known kind to its own members, which the getters read. A
 * kind the API adds later is handed on as it came: getKind names it, and getAnswered holds its
 * members.
 *
 * @internal
 */
trait ByKind
{
    // The value as the answer gave it, as JSON, so that nothing a caller does with a read of it
    // reaches what the next one reads.
    private ?string $answered = null;

    /**
     * The value as the answer gave it, each member by its name in the API, or null on a value you
     * made yourself.
     */
    public function getAnswered(): ?\stdClass
    {
        return $this->answered === null ? null : json_decode($this->answered);
    }

    /**
     * Keeps the value as it came, and answers what of it the getters read: its kind, and a known
     * kind's own members. ObjectSerializer.php reads the value through this.
     *
     * @internal
     */
    public function asAnswered(\stdClass $value): \stdClass
    {
        $this->answered = json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        $read = new \stdClass();
        foreach (['kind', ...(static::kinds()[$value->kind] ?? [])] as $name) {
            $read->{$name} = $value->{$name};
        }

        return $read;
    }

    /**
     * What is written of the value: for a kind the SDK doesn't know, every member it came with, so
     * that a print of it and json_encode leave none out. ObjectSerializer.php writes it through this.
     *
     * @internal
     */
    public function asWritten(\stdClass $written): \stdClass
    {
        $came = $this->getAnswered();
        if ($came === null || isset(static::kinds()[$came->kind])) {
            return $written;
        }

        return (object) ((array) $written + (array) $came);
    }
}
