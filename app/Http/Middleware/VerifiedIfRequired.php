<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifiedIfRequired
{
    public function handle(Request $request, Closure $next)
    {
        if (config('security.require_verified_email') && !$request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
