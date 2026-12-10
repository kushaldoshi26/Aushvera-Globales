<?php

namespace App\Listeners;

use App\Services\SessionSecurity;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;

class StartAuthSession
{
    public function __construct(private SessionSecurity $sessions)
    {
    }

    public function handle(Login $event): void
    {
        if (!request()->hasSession()) {
            return;
        }
        $user = $event->user;

        // A "remember me" cookie only works for customers, and only until the date set at sign-in.
        // Without a record the SecureSession middleware signs the browser out.
        if (Auth::guard('web')->viaRemember() && ($user->isStaff() || !$user->remember_expires_at?->isFuture())) {
            request()->session()->forget(SessionSecurity::KEY);
            return;
        }

        request()->session()->put(SessionSecurity::KEY, $this->sessions->issue($user, $event->remember));
        request()->session()->put('av_confirmed_at', Auth::guard('web')->viaRemember() ? 0 : now()->getTimestamp());
    }
}
