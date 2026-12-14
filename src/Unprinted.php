<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * An address an answer holds is its own credential, which reads or opens what it names with no key:
 * echo, print_r and var_dump of the three models that hold one print it as *, or as null where it
 * holds none. json_encode and var_export keep it, and so does a logger that writes JSON. You read it
 * by its own getter.
 *
 * @internal
 */
trait Unprinted
{
    /** The model as JSON, with its address as *, or as null where it holds none. */
    public function __toString()
    {
        return (string) json_encode($this->printed(), JSON_PRETTY_PRINT);
    }

    /**
     * The model's members as print_r and var_dump show them, with its address as *, or as null where
     * it holds none.
     */
    public function __debugInfo(): array
    {
        return $this->printed();
    }

    private function printed(): array
    {
        $hidden = static function (mixed $value) use (&$hidden): mixed {
            if (!is_object($value) && !is_array($value)) {
                return $value;
            }
            $shown = [];
            foreach ((array) $value as $name => $held) {
                $address = in_array($name, ['url', 'embed_url', 'prepare_url'], true) && $held !== null;
                $shown[$name] = $address ? '*' : $hidden($held);
            }

            return $shown;
        };

        return $hidden(ObjectSerializer::sanitizeForSerialization($this));
    }
}
