<?php

// What every spec loads first. The environment is stripped of every credential before the SDK or a
// spec loads, so that no spec has a key from the shell to reach the API with.

declare(strict_types=1);

require_once __DIR__ . '/Support/Credentials.php';

XipHub\XipSign\Sdk\Tests\Support\Credentials::stripEnvironment();

require_once __DIR__ . '/../vendor/autoload.php';
