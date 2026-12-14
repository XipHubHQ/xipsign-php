<?php

// The specs run with no credential in their environment.

declare(strict_types=1);

namespace XipHub\XipSign\Sdk\Tests;

use PHPUnit\Framework\TestCase;
use XipHub\XipSign\Sdk\Tests\Support\Credentials;

final class CredentialsTest extends TestCase
{
    public function testTheEnvironmentHoldsNoCredential(): void
    {
        self::assertSame(
            [],
            Credentials::left(Credentials::environment()),
            'tests/bootstrap.php strips each before any spec loads',
        );
    }

    public function testAKeyATokenAndTheXipSignVariablesAreCredentials(): void
    {
        $environment = [
            'XIPSIGN_KEY' => 'stand-in',
            'XIPSIGN_WEBHOOK_SECRET' => 'stand-in',
            'XIPSIGN_ENVELOPE_ID' => 'stand-in',
            'GITHUB_TOKEN' => 'stand-in',
            'PLAIN_SETTING' => 'kept',
        ];

        self::assertSame(
            ['GITHUB_TOKEN', 'XIPSIGN_ENVELOPE_ID', 'XIPSIGN_KEY', 'XIPSIGN_WEBHOOK_SECRET'],
            Credentials::left($environment),
        );
    }
}
