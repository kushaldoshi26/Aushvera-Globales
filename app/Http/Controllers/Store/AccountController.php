<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Traits\RecordsLoginHistory;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\SessionSecurity;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Sign in, sign up, password reset and the customer's account page. */
class AccountController extends Controller
{
    use RecordsLoginHistory;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function showAdminLogin()
    {
        $user = Auth::user();
        if ($user) {
            return redirect()->route($user->isStaff() ? 'admin.dashboard' : 'account');
        }

        return view('auth.admin-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:200']);
        $email = strtolower(trim($data['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $staff = (bool) $user?->isStaff();

        // Short windows only, so nobody can lock a real customer out for long.
        $limits = [
            "login|$email|{$request->ip()}" => [config($staff ? 'security.admin.login_attempts_per_minute' : 'security.customer.login_attempts_per_minute'), 60],
            "login-pair|$email|{$request->ip()}" => [$staff ? 9 : 15, 900],
            "login-account|$email" => [$staff ? 15 : 30, 3600],
            "login-ip|{$request->ip()}" => [30, 60],
        ];

        foreach ($limits as $key => [$max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $wait = RateLimiter::availableIn($key);
                Security::record('login_blocked', 'Sign-in rate limit reached', $user, ['email' => $email]);

                return response()->view('errors.429', ['wait' => $wait], 429)->header('Retry-After', (string) $wait);
            }
        }

        // Hash check even for unknown emails, so response time does not reveal who has an account.
        $valid = Hash::check($data['password'], $user->password ?? self::dummyHash());

        if (!$user || !$valid || $user->is_active === false) {
            foreach ($limits as $key => [, $seconds]) {
                RateLimiter::hit($key, $seconds);
            }
            Security::record('login_failed', 'Failed sign-in', $user, ['email' => $email]);
            if ($staff && RateLimiter::attempts("login|$email|{$request->ip()}") === 3) {
                Security::notify($user, 'Several failed sign-in attempts were made on your admin account.');
            }
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }

        RateLimiter::clear("login|$email|{$request->ip()}");
        RateLimiter::clear("login-pair|$email|{$request->ip()}");

        $remember = $request->boolean('remember') && !$staff;
        $days = config('security.customer.remember_days');
        if ($remember) {
            $user->forceFill(['remember_expires_at' => now()->addDays($days)])->save();
        }
        $guard = Auth::guard('web');
        $guard->setRememberDuration($days * 1440);
        $guard->login($user, $remember);
        $request->session()->regenerate();

        $user->update(['last_login_at' => now()]);
        $this->recordLoginHistory($user->id, 'email');

        return redirect()->intended($staff ? route('admin.dashboard') : route('account'));
    }

    private static function dummyHash(): string
    {
        static $hash;

        return $hash ??= Hash::make('not-a-real-password');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => Security::passwordRules(),
            // Hidden field that only bots fill in.
            'website' => 'prohibited',
            // Public sign-up can never choose these.
            'role' => 'prohibited',
            'admin_level' => 'prohibited',
            'is_active' => 'prohibited',
            'email_verified_at' => 'prohibited',
        ]);

        $user = User::create($data + ['role' => 'user', 'is_active' => true]);
        Auth::login($user);
        $request->session()->regenerate();
        $this->recordLoginHistory($user->id, 'email');
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::error('Verification mail failed: ' . $e->getMessage());
        }

        return redirect()->intended(route('account'))->with('status', 'Welcome to Aushvera!');
    }

    public function logout(Request $request)
    {
        if ($user = $request->user()) {
            app(SessionSecurity::class)->current($user)?->update(['revoked_at' => now()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendCode(Request $request)
    {
        $email = strtolower($request->validate(['email' => 'required|email'])['email']);

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $code = (string) random_int(100000, 999999);
            Cache::put("reset:{$email}", ['code' => Hash::make($code), 'tries' => 0, 'expires' => now()->addMinutes(30)->getTimestamp()], now()->addMinutes(30));
            try {
                Mail::to($email)->send(new OtpMail($code, 'reset'));
            } catch (\Throwable $e) {
                Log::error('Password reset mail failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('password.reset', ['email' => $email])
            ->with('status', 'If that email has an account, we have sent a 6-digit code to it.');
    }

    public function showReset(Request $request)
    {
        return view('auth.reset', ['email' => $request->query('email')]);
    }

    public function reset(Request $request, SessionSecurity $sessions)
    {
        $data = $request->validate(['email' => 'required|email', 'code' => 'required|digits:6']);
        $email = strtolower($data['email']);
        $key = 'reset:' . $email;
        $entry = Cache::get($key);
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$entry || !$user || $entry['tries'] >= 5 || $entry['expires'] < now()->getTimestamp() || !Hash::check($data['code'], $entry['code'])) {
            if ($entry) {
                $entry['tries']++;
                // Wrong guesses never extend the original expiry.
                Cache::put($key, $entry, max(1, $entry['expires'] - now()->getTimestamp()));
            }
            throw ValidationException::withMessages(['code' => 'The code is wrong or has expired.']);
        }

        $password = $request->validate(['password' => Security::passwordRules($user->isStaff())])['password'];
        $user->forceFill(['password' => $password, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $sessions->revokeAll($user);
        Cache::forget($key);
        Security::record('password_reset', 'Password reset with email code', $user);
        Security::notify($user, 'Your password was reset.');

        return redirect()->route('login')->with('status', 'Password changed. Please sign in.');
    }

    public function account(Request $request)
    {
        return view('frontend.account', [
            'user' => $request->user(),
            'orders' => $request->user()->orders()->with('items.product')->latest()->get(),
        ]);
    }

    public function update(Request $request)
    {
        $request->user()->update($request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|digits:6',
        ]));

        return back()->with('status', 'Profile saved.');
    }

    public function password(Request $request, SessionSecurity $sessions)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => Security::passwordRules($user->isStaff()),
        ]);
        $user->update(['password' => $data['password']]);
        $sessions->revokeAll($user, $sessions->current($user)?->id);
        $request->session()->regenerate();
        Security::record('password_changed', 'Password changed', $user);
        Security::notify($user, 'Your password was changed. Other devices were signed out.');

        return back()->with('status', 'Password changed. Other devices have been signed out.');
    }
}
