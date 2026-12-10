<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Sensitive actions need the password to have been entered recently. */
class RecentAuth
{
    public function handle(Request $request, Closure $next)
    {
        $at = (int) $request->session()->get('av_confirmed_at', 0);

        if ($at < now()->subMinutes(config('security.confirm_minutes'))->getTimestamp()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Please confirm your password first.', 'confirm_url' => route('password.confirm')], 423);
            }
            $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : url()->previous());

            return redirect()->route('password.confirm');
        }

        return $next($request);
    }
}
