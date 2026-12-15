<?php

namespace App\Actions\Auth;

use App\Models\AccessLog;
use App\Models\SystemParameter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AttemptLogin
{
    public function __construct(private readonly AccessAuditAlert $auditAlert) {}

    /**
     * RF-001..004: verificar credenciales y aplicar bloqueo bajo una transacción.
     * La bitácora se escribe después: su fallo no cancela la autenticación.
     */
    public function handle(string $username, string $password, ?string $ip, ?string $userAgent): ?User
    {
        [$user, $authenticated] = DB::transaction(fn (): array => $this->verifyCredentials($username, $password));
        $this->recordAttempt($user, $username, $authenticated, $ip, $userAgent);

        return $authenticated ? $user : null;
    }

    /** @return array{?User, bool} */
    private function verifyCredentials(string $username, string $password): array
    {
        $user = User::query()->where('username', $username)->lockForUpdate()->first();

        if ($user === null) {
            return [null, false];
        }

        if (! $user->is_active || ($user->locked_until !== null && $user->locked_until->isFuture())) {
            return [$user, false];
        }

        if (password_get_info($user->getAuthPassword())['algoName'] !== 'argon2id'
            || ! Hash::check($password, $user->getAuthPassword())) {
            $this->recordFailure($user);

            return [$user, false];
        }

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return [$user, true];
    }

    private function recordFailure(User $user): void
    {
        $attempts = $user->failed_attempts + 1;
        $user->failed_attempts = $attempts;

        if ($attempts >= SystemParameter::positiveInteger('LOGIN_MAX_ATTEMPTS', 3)) {
            $user->locked_until = now()->addMinutes(SystemParameter::positiveInteger('LOGIN_LOCK_MINUTES', 5));
        }

        $user->save();
    }

    private function recordAttempt(?User $user, string $username, bool $authenticated, ?string $ip, ?string $userAgent): void
    {
        try {
            AccessLog::query()->create([
                'user_id' => $user?->getKey(),
                'attempted_username' => $username,
                'result' => $authenticated ? 'success' : 'failure',
                'ip_address' => $ip,
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 500),
            ]);
        } catch (\Throwable $exception) {
            $this->auditAlert->reportFailure($exception);
        }
    }
}
