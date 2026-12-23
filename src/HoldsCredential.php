<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * A model that holds a credential of its own, an address or a new webhook's secret, keeps it in a
 * SensitiveParameterValue: var_export and a cast to an array show nothing of it, and you read it by
 * its own getter, or its offset or name. serialize keeps it, as json_encode does, since either is
 * how an answer is handed on.
 *
 * @internal
 */
trait HoldsCredential
{
    /** What serialize writes: each member as it is, the credential's name beside it, to wrap again. */
    public function __serialize(): array
    {
        $members = [];
        $wrapped = [];
        foreach ($this->container as $name => $held) {
            if ($held instanceof \SensitiveParameterValue) {
                $wrapped[] = $name;
                $held = $held->getValue();
            }
            $members[$name] = $held;
        }

        return [$members, $wrapped, $this->openAPINullablesSetToNull];
    }

    /** Reads what __serialize wrote. */
    public function __unserialize(#[\SensitiveParameter] array $data): void
    {
        [$this->container, $wrapped, $this->openAPINullablesSetToNull] = $data;
        foreach ($wrapped as $name) {
            $this->hold($name);
        }
    }

    // Wraps a member that has a value.
    private function hold(string $name): void
    {
        if ($this->container[$name] !== null) {
            $this->container[$name] = new \SensitiveParameterValue($this->container[$name]);
        }
    }
}
