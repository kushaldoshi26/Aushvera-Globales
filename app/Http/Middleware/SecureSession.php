<?php

namespace App\Http\Middleware;

use App\Services\SessionSecurity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Runs on every web request: expired / revoked sessions end here, and MFA is enforced. */
class SecureSession
{
    public function __construct(private SessionSecurity $sessions)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return $next($request);
        }

        $session = $this->sessions->current($user);

        if (!$session || !$this->sessions->isAlive($session, $user) || $user->is_active === false) {
            $session?->update(['revoked_at' => $session->revoked_at ?? now()]);
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $user->is_active === false ? 'This account is deactivated.' : 'Your session has ended. Please sign in again.';
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $message], 401);
            }

            return redirect()->guest(route('login'))->with('error', $message);
        }

        // Background polling must not keep an idle session alive.
        $background = $request->routeIs('session.status') || $request->headers->has('X-Background');
        if (!$background && $session->last_activity_at->lt(now()->subSeconds(20))) {
            $session->update(['last_activity_at' => now()]);
        }

        $needsMfa = $user->two_factor_enabled || ($user->isStaff() && config('security.admin.mfa_required'));
        if ($needsMfa && !$session->mfa_passed_at && !$request->routeIs('mfa.*', 'logout', 'session.*')) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Two-step verification required.'], 403);
            }
            if ($request->isMethod('GET') && !$request->routeIs('login')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route($user->two_factor_enabled ? 'mfa.challenge' : 'mfa.setup');
        }

        $response = $next($request);
        // Signed-in pages must never sit in a shared or back-button cache.
        if (!$request->routeIs('media')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
