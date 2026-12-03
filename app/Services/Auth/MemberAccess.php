<?php

namespace App\Services\Auth;

use App\Exceptions\ApiException;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use App\Support\AuditNote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use SensitiveParameter;

/**
 * Cambiar el PIN propio, reponerlo desde el servidor y cerrar sesiones.
 */
final class MemberAccess
{
    public static function changeOwnPin(
        User $member,
        #[SensitiveParameter] string $currentPin,
        #[SensitiveParameter] string $newPin,
    ): void {
        DB::transaction(function () use ($member, $currentPin, $newPin): void {
            $locked = User::query()->lockForUpdate()->findOrFail($member->getKey());
            $token = $member->currentAccessToken();
            if ($token instanceof PersonalAccessToken && ! $locked->tokens()->whereKey($token->getKey())->exists()) {
                throw ApiException::unauthorized('Tu sesión terminó. Ingresa otra vez.');
            }
            if ($locked->pin_hash === null || ! Hash::check($currentPin, $locked->pin_hash)) {
                throw ApiException::invalid('El PIN actual no coincide.', 'incorrect_current_pin');
            }

            $locked->update(['pin_hash' => Hash::make($newPin), 'failed_login_attempts' => 0, 'locked_until' => null]);
            self::closeSessions($locked, $token instanceof PersonalAccessToken ? $token : null);
            AuditNote::add($locked, 'pin_changed', 'users', $locked->getKey());
        });
    }

    /** PIN nuevo: desbloquea la cuenta y cierra sus sesiones. */
    public static function resetPin(User $member, #[SensitiveParameter] string $pin, ?User $by = null): void
    {
        DB::transaction(function () use ($member, $pin, $by) {
            $member->update([
                'pin_hash' => Hash::make($pin),
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ]);
            self::closeSessions($member);
            AuditNote::add($by, 'pin_reset', 'users', $member->getKey());
        });
    }

    /** Celular perdido: cierra todas sus sesiones. */
    public static function revokeSessions(User $member, ?User $by = null): void
    {
        DB::transaction(function () use ($member, $by) {
            self::closeSessions($member);
            AuditNote::add($by, 'sessions_revoked', 'users', $member->getKey());
        });
    }

    private static function closeSessions(User $member, ?PersonalAccessToken $keep = null): void
    {
        $tokens = $member->tokens();
        if ($keep !== null) {
            $tokens->whereKeyNot($keep->getKey());
        }
        $tokens->delete();

        // También las sesiones del panel web.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $member->getKey())->delete();
        }
        TwoFactorChallenge::query()
            ->where('user_id', $member->getKey())
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }
}
