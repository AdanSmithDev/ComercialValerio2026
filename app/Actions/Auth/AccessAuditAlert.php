<?php

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccessAuditAlert
{
    private const string LAST_FAILURE = 'access-audit.last-write-failure';

    /** BR-004: keep the incident visible even if the database-backed log is unavailable. */
    public function reportFailure(Throwable $exception): void
    {
        rescue(static fn (): bool => Cache::store('file')->forever(self::LAST_FAILURE, now()->format('d/m/Y H:i T')), report: false);
        rescue(static function () use ($exception): void {
            Log::critical('No se pudo registrar un intento de acceso.', ['exception' => $exception]);
        }, report: false);
    }

    public function lastFailure(): ?string
    {
        $timestamp = rescue(static fn (): mixed => Cache::store('file')->get(self::LAST_FAILURE), report: false);

        return is_string($timestamp) ? $timestamp : null;
    }
}
