<?php

namespace App\Services\Traceability;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Request;

class CorrelationManager
{
    private static ?string $currentTraceId = null;

    /**
     * Initializes a root trace ID for the entire unified pricing cycle loop or inherits from incoming API request.
     */
    public static function startTrace(): string
    {
        self::$currentTraceId = Request::header('X-Correlation-ID', (string) Str::uuid());
        return self::$currentTraceId;
    }

    /**
     * Get the active trace ID. Can be formally injected into Eloquent models or API headers.
     */
    public static function getTraceId(): ?string
    {
        return self::$currentTraceId;
    }

    /**
     * Resets trace context cleanly (usually after cycle terminate).
     */
    public static function clear(): void
    {
        self::$currentTraceId = null;
    }
}
