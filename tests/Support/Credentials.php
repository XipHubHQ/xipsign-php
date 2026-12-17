<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests\Support;

/**
 * Keeps every credential out of the specs. tests/bootstrap.php strips each before any spec loads:
 * anything in the environment shaped like a credential, or named for XipSign, goes. The day a real
 * key sits in a developer's shell, a spec that could reach the API still has nothing to reach it
 * with, and the specs keep saying so.
 */
final class Credentials
{
    // A variable that is a secret in itself, in any case.
    private const SECRET = '/TOKEN|SECRET|PASSWORD|CREDENTIAL|AUTH|APIKEY|API_KEY|_KEY\z|_KEYS\z|COOKIE|PRIVATE/i';

    // The variables XipSign's own README reads, XIPSIGN_KEY and XIPSIGN_WEBHOOK_SECRET, and any other
    // named for it.
    private const XIPSIGN = '/\AXIPSIGN_/i';

    /**
     * The name of each such variable in an environment, sorted.
     *
     * @param array<string, mixed> $environment
     *
     * @return list<string>
     */
    public static function left(array $environment): array
    {
        $names = array_values(array_filter(
            array_map(strval(...), array_keys($environment)),
            static fn (string $name) => preg_match(self::SECRET, $name) === 1
                || preg_match(self::XIPSIGN, $name) === 1,
        ));
        sort($names);

        return $names;
    }

    /** Every variable this process reads its environment from. */
    public static function environment(): array
    {
        return getenv() + $_ENV + $_SERVER;
    }

    /** Removes each such variable from this process's environment. */
    public static function stripEnvironment(): void
    {
        foreach (self::left(self::environment()) as $name) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
    }
}
