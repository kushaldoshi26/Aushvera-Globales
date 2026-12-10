<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuthSession;
use App\Services\SessionSecurity;
use App\Support\Security;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Account security page, password confirmation, email verification and session keep-alive. */
class SecurityController extends Controller
{
    public function __construct(private SessionSecurity $sessions)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('frontend.security', [
            'user' => $user,
            'current' => $this->sessions->current($user),
            'devices' => $user->authSessions()->whereNull('revoked_at')->latest('last_activity_at')->get()
                ->filter(fn (AuthSession $s) => $this->sessions->isAlive($s, $user)),
            'history' => DB::table('login_history')->where('user_id', $user->id)->latest('login_time')->limit(10)->get(),
            'linked' => $user->socialAccounts()->pluck('provider')->all(),
        ]);
    }

    public function revoke(Request $request, int $session)
    {
        $user = $request->user();
        $record = $user->authSessions()->findOrFail($session);
        $record->update(['revoked_at' => now()]);
        $this->sessions->forgetRememberCookies($user);
        Security::record('session_revoked', 'Signed out a device', $user);

        return back()->with('status', 'That device has been signed out.');
    }

    public function revokeOthers(Request $request)
    {
        $user = $request->user();
        $this->sessions->revokeAll($user, $this->sessions->current($user)?->id);
        Security::record('session_revoked', 'Signed out all other devices', $user);

        return back()->with('status', 'All other devices have been signed out.');
    }

    public function status(Request $request)
    {
        $user = $request->user();
        $session = $this->sessions->current($user);

        return response()->json([
            'seconds_left' => $session ? $this->sessions->secondsLeft($session, $user) : 0,
        ]);
    }

    public function keepAlive(Request $request)
    {
        // SecureSession has already refreshed the activity time for this request.
        return $this->status($request);
    }

    public function showConfirm()
    {
        return view('auth.confirm');
    }

    public function confirm(Request $request)
    {
        $user = $request->user();
        $key = 'confirm|' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->view('errors.429', ['wait' => RateLimiter::availableIn($key)], 429);
        }
        $password = $request->validate(['password' => 'required|string'])['password'];
        if (!Hash::check($password, $user->password)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['password' => 'That password is not correct.']);
        }
        RateLimiter::clear($key);
        $request->session()->put('av_confirmed_at', now()->getTimestamp());

        return redirect()->intended(route('security'));
    }

    public function verifyNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('account') : view('auth.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        if (!$request->user()->hasVerifiedEmail() && $request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->route('account')->with('status', 'Email verified. Thank you!');
    }

    public function resend(Request $request)
    {
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'We could not send the email right now. Please try again later.');
        }

        return back()->with('status', 'Verification email sent.');
    }
}
