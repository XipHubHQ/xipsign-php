<?php

declare(strict_types=1);

// Written by scripts/generate.sh from openapi.json's info.version and server.

namespace XipHub\XipSign\Sdk;

final class ApiVersion
{
    /** The version of XipSign's API this SDK is generated from, which every request names. */
    public const VERSION = '2026-09-26';

    /** Where the API answers. */
    public const ORIGIN = 'https://api.xipsign.com';
}
