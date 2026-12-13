<?php

namespace Tests;

use App\Services\SessionSecurity;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Signed in the way a real login leaves things: with a session record, two-step done. */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);
        $sessions = app(SessionSecurity::class);
        $token = $sessions->issue($user);
        $user->authSessions()->latest('id')->first()->update(['mfa_passed_at' => now()]);

        return $this->withSession([SessionSecurity::KEY => $token, 'av_confirmed_at' => now()->getTimestamp()]);
    }
}
