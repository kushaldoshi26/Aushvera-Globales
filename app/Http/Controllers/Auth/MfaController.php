<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SessionSecurity;
use App\Services\Totp;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Two-step verification with an authenticator app. Required for admins, optional for customers. */
class MfaController extends Controller
{
    public function __construct(private Totp $totp, private SessionSecurity $sessions)
    {
    }

    public function showSetup(Request $request)
    {
        $user = $request->user();
        if ($user->two_factor_enabled) {
            return redirect()->route('security');
        }
        $secret = $request->session()->get('mfa_setup') ?? $this->totp->secret();
        $request->session()->put('mfa_setup', $secret);

        return view('auth.mfa-setup', ['secret' => $secret, 'uri' => $this->totp->uri($secret, $user->email)]);
    }

    public function setup(Request $request)
    {
        $user = $request->user();
        abort_if($user->two_factor_enabled, 403);
        $code = $request->validate(['code' => 'required|string|max:12'])['code'];
        $secret = $request->session()->get('mfa_setup');
        $step = $secret ? $this->totp->verify($secret, $code) : null;

        if ($step === null) {
            $this->failed($request, $user);
            throw ValidationException::withMessages(['code' => 'That code did not match. Check the time on your phone and try the newest code.']);
        }

        $user->forceFill(['two_factor_enabled' => true, 'two_factor_secret' => $secret, 'two_factor_last_step' => $step, 'two_factor_verified_at' => now()])->save();
        $request->session()->forget('mfa_setup');
        $codes = $this->newRecoveryCodes($user);
        $this->sessions->passMfa($this->sessions->current($user));
        RateLimiter::clear('mfa|' . $user->id);
        Security::record('mfa_enabled', 'Two-step verification turned on', $user);
        Security::notify($user, 'Two-step verification was turned on for your account.');

        return view('auth.mfa-recovery', ['codes' => $codes]);
    }

    public function showChallenge(Request $request)
    {
        return $request->user()->two_factor_enabled ? view('auth.mfa-challenge') : redirect()->route('mfa.setup');
    }

    public function challenge(Request $request)
    {
        $user = $request->user();
        abort_unless($user->two_factor_enabled, 403);
        $code = trim($request->validate(['code' => 'required|string|max:20'])['code']);

        $step = $this->totp->verify($user->two_factor_secret, $code, $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();
        } elseif (!$this->useRecoveryCode($user, $code)) {
            if ($locked = $this->failed($request, $user)) {
                return $locked;
            }
            throw ValidationException::withMessages(['code' => 'That code is not valid.']);
        }

        RateLimiter::clear('mfa|' . $user->id);
        $this->sessions->passMfa($this->sessions->current($user));
        $request->session()->regenerate();
        if ($user->isStaff()) {
            Security::notify($user, 'A new sign-in to your admin account was completed.');
        }

        return redirect()->intended($user->isStaff() ? route('admin.dashboard') : route('account'));
    }

    public function recovery(Request $request)
    {
        $user = $request->user();
        abort_unless($user->two_factor_enabled, 403);
        Security::record('mfa_recovery_regenerated', 'New recovery codes created', $user);

        return view('auth.mfa-recovery', ['codes' => $this->newRecoveryCodes($user)]);
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        abort_if($user->isStaff() && config('security.admin.mfa_required'), 403, 'Admins must keep two-step verification on.');
        $user->forceFill(['two_factor_enabled' => false, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_last_step' => null])->save();
        Security::record('mfa_disabled', 'Two-step verification turned off', $user);
        Security::notify($user, 'Two-step verification was turned off for your account.');

        return redirect()->route('security')->with('status', 'Two-step verification is off.');
    }

    /** After five wrong codes the whole sign-in is thrown away. */
    private function failed(Request $request, User $user)
    {
        $key = 'mfa|' . $user->id;
        RateLimiter::hit($key, 900);
        Security::record('mfa_failed', 'Wrong two-step code', $user);

        if (RateLimiter::attempts($key) < 5) {
            return null;
        }

        $this->sessions->current($user)?->update(['revoked_at' => now()]);
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Security::notify($user, 'Five wrong two-step codes were entered after your password. Change your password if this was not you.');

        return redirect()->route('login')->with('error', 'Too many wrong codes. Please wait 15 minutes and sign in again.');
    }

    private function newRecoveryCodes(User $user): array
    {
        $codes = array_map(fn () => strtoupper(Str::random(5) . '-' . Str::random(5)), range(1, 8));
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes)])->save();

        return $codes;
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        if (!preg_match('/^[A-Za-z0-9]{5}-[A-Za-z0-9]{5}$/', $code)) {
            return false;
        }
        $hashes = $user->two_factor_recovery_codes ?? [];
        foreach ($hashes as $i => $hash) {
            if (Hash::check(strtoupper($code), $hash)) {
                unset($hashes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();
                Security::record('mfa_recovery_used', 'A recovery code was used', $user);

                return true;
            }
        }

        return false;
    }
}
