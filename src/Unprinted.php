<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * The address of a sealed copy, a signing session, a draft's preparing page or a signing request's
 * document is its own credential, which reads or opens what it names with no key, and so is a new
 * webhook's signing secret: echo, print_r and var_dump of a model that holds one, or holds a model
 * that does, print it as *, or as null where the answer holds none, and var_export and a cast to an
 * array show nothing of it (HoldsCredential.php). json_encode and serialize keep it, and so does a
 * logger that writes JSON. You read it by its own getter.
 *
 * @internal
 */
trait Unprinted
{
    /** The model as JSON, with its credential as *, or as null where it holds none. */
    public function __toString()
    {
        return (string) json_encode($this->printed(), JSON_PRETTY_PRINT);
    }

    /**
     * The model's members as print_r and var_dump show them, with its credential as *, or as null
     * where it holds none.
     */
    public function __debugInfo(): array
    {
        return $this->printed();
    }

    private function printed(): array
    {
        // The members that are credentials, by the names the API gives them. A webhook's url is where
        // you asked for it to be sent, and is printed.
        $credentials = $this instanceof Model\WebhookCreated ? ['secret'] : ['url', 'embed_url', 'prepare_url'];
        $hidden = static function (mixed $value) use (&$hidden, $credentials): mixed {
            if (!is_object($value) && !is_array($value)) {
                return $value;
            }
            $shown = [];
            foreach ((array) $value as $name => $held) {
                $credential = in_array($name, $credentials, true) && $held !== null;
                $shown[$name] = $credential ? '*' : $hidden($held);
            }

            return $shown;
        };

        return $hidden(ObjectSerializer::sanitizeForSerialization($this));
    }
}
