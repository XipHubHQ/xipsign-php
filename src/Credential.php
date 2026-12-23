<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * An address that opens what it names, or a new webhook's secret, as a model holds it: var_export,
 * print_r, var_dump and a cast to an array show nothing of it. serialize writes it, as json_encode
 * writes it from a model, since either is how an answer is handed on.
 *
 * @internal
 */
final class Credential
{
    private \SensitiveParameterValue $held;

    private function __construct(#[\SensitiveParameter] mixed $value)
    {
        $this->held = new \SensitiveParameterValue($value);
    }

    /** The value wrapped, or null where there is none. */
    public static function of(#[\SensitiveParameter] mixed $value): ?self
    {
        return $value === null ? null : new self($value);
    }

    public function value(): mixed
    {
        return $this->held->getValue();
    }

    /** What serialize writes: the value, which SensitiveParameterValue alone would refuse. */
    public function __serialize(): array
    {
        return [$this->value()];
    }

    /** Reads what __serialize wrote. */
    public function __unserialize(#[\SensitiveParameter] array $data): void
    {
        $this->held = new \SensitiveParameterValue($data[0]);
    }
}
