<?php

namespace App\Services;

use App\Models\AuthSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Server-side record of every signed-in browser: limits, expiry and revocation. */
class SessionSecurity
{
    public const KEY = 'av_sid';

    public function policy(User $user): array
    {
        return config($user->isStaff() ? 'security.admin' : 'security.customer');
    }

    /** Create the record for a fresh sign-in and return the secret kept in the session. */
    public function issue(User $user, bool $remember = false): string
    {
        $token = Str::random(64);
        $remember = $remember && !$user->isStaff() && $user->remember_expires_at?->isFuture();

        AuthSession::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'remember' => $remember,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 490, ''),
            'last_activity_at' => now(),
            'expires_at' => $remember ? $user->remember_expires_at : now()->addMinutes($this->policy($user)['absolute_minutes']),
        ]);

        // Admins only displace older sessions after the second factor succeeds.
        if (!$user->isStaff() || !config('security.admin.mfa_required')) {
            $this->enforceLimit($user);
        }

        return $token;
    }

    public function current(User $user): ?AuthSession
    {
        $token = request()->hasSession() ? request()->session()->get(self::KEY) : null;

        return $token
            ? AuthSession::where('token_hash', hash('sha256', $token))->where('user_id', $user->id)->first()
            : null;
    }

    public function isAlive(AuthSession $session, User $user): bool
    {
        if ($session->revoked_at || $session->expires_at->isPast()) {
            return false;
        }

        return $session->remember || $session->last_activity_at->gt(now()->subMinutes($this->policy($user)['idle_minutes']));
    }

    public function secondsLeft(AuthSession $session, User $user): int
    {
        $until = $session->expires_at;
        if (!$session->remember) {
            $idle = $session->last_activity_at->copy()->addMinutes($this->policy($user)['idle_minutes']);
            $until = $idle->lt($until) ? $idle : $until;
        }

        return max(0, (int) now()->diffInSeconds($until, false));
    }

    public function passMfa(AuthSession $session): void
    {
        $session->update(['mfa_passed_at' => now()]);
        $this->enforceLimit($session->user, $session->id);
    }

    /** Keep only the newest N live sessions. Locks the user row so two logins cannot race. */
    public function enforceLimit(User $user, ?int $keepId = null): void
    {
        DB::transaction(function () use ($user, $keepId) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $live = AuthSession::where('user_id', $user->id)->whereNull('revoked_at')->latest('id')->get()
                ->filter(fn (AuthSession $s) => $this->isAlive($s, $user))
                ->sortByDesc(fn (AuthSession $s) => [$s->id === $keepId, $s->id]);

            $extra = $live->slice(max(1, $this->policy($user)['max_sessions']));
            if ($extra->isNotEmpty()) {
                AuthSession::whereIn('id', $extra->pluck('id'))->update(['revoked_at' => now()]);
                $this->forgetRememberCookies($user);
            }
        });
    }

    /** Revoke every session of a user, optionally keeping the one in use. */
    public function revokeAll(User $user, ?int $exceptId = null): void
    {
        AuthSession::where('user_id', $user->id)->whereNull('revoked_at')
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->update(['revoked_at' => now()]);
        $this->forgetRememberCookies($user);
        $user->tokens()->delete();
    }

    public function forgetRememberCookies(User $user): void
    {
        DB::table('users')->where('id', $user->id)->update(['remember_token' => Str::random(60), 'remember_expires_at' => null]);
    }
}
