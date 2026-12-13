<?php

namespace App\Http\Controllers;

use App\Http\Traits\RecordsLoginHistory;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * Google / Facebook sign-in. Accounts are matched on the provider's user id. The only email match
 * allowed is Google with a verified address onto an existing account whose email is already
 * verified (Google vouches for that mailbox). Signing in this way never grants a role: an admin
 * keeps their role and still has to pass the normal two-step check.
 */
class SocialAuthController extends Controller
{
    use RecordsLoginHistory;

    private const NAMES = ['google' => 'Google', 'facebook' => 'Facebook'];

    public function redirect(Request $request, string $provider)
    {
        if (!$this->configured($provider)) {
            return redirect()->route(Auth::check() ? 'security' : 'login')
                ->with('error', self::NAMES[$provider] . ' login is not configured yet. Please use email and password.');
        }
        $request->session()->forget('oauth_link');

        return $this->driver($provider)->redirect();
    }

    /** Signed-in user connects a provider from the security page. */
    public function link(Request $request, string $provider)
    {
        $response = $this->redirect($request, $provider);
        if ($this->configured($provider)) {
            $request->session()->put('oauth_link', $request->user()->id);
        }

        return $response;
    }

    public function callback(Request $request, string $provider)
    {
        $name = self::NAMES[$provider];
        $linking = $request->session()->pull('oauth_link');

        if ($request->has('error')) {
            return redirect()->route(Auth::check() ? 'security' : 'login')->with('error', "$name sign-in was cancelled.");
        }

        try {
            $social = $this->driver($provider)->user();
        } catch (\Throwable $e) {
            Log::warning("$name callback failed: " . get_class($e));

            return redirect()->route('login')->with('error', "$name login failed. Please try again.");
        }

        $id = (string) $social->getId();
        $email = strtolower((string) $social->getEmail());
        $account = SocialAccount::where('provider', $provider)->where('provider_id', $id)->first();

        if (Auth::check()) {
            if ($linking !== Auth::id()) {
                return redirect()->route('account');
            }
            if ($account && $account->user_id !== Auth::id()) {
                return redirect()->route('security')->with('error', "That $name account is connected to another user.");
            }
            SocialAccount::updateOrCreate(['user_id' => Auth::id(), 'provider' => $provider], ['provider_id' => $id]);
            Security::record('social_linked', "$name connected", Auth::user());

            return redirect()->route('security')->with('status', "$name connected.");
        }

        if ($account) {
            $user = $account->user;
        } else {
            $verified = $provider === 'google' && filter_var($social->user['email_verified'] ?? $social->user['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (!$email || ($provider === 'google' && !$verified)) {
                return redirect()->route('login')->with('error', "$name did not share a verified email address. Please sign up with email instead.");
            }
            $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($existing && !($provider === 'google' && $verified && $existing->hasVerifiedEmail())) {
                return redirect()->route('login')->with('error', "An account with this email already exists. Sign in with your password, then connect $name under Security.");
            }

            $user = $existing ?: DB::transaction(function () use ($social, $email, $verified, $provider, $id) {
                $user = User::create(['name' => $social->getName() ?: Str::before($email, '@'), 'email' => $email, 'password' => Str::random(48), 'role' => 'user', 'is_active' => true]);
                if ($verified) {
                    $user->markEmailAsVerified();
                }
                $user->socialAccounts()->create(['provider' => $provider, 'provider_id' => $id]);

                return $user;
            });
        }

        if ($user->is_active === false) {
            return redirect()->route('login')->with('error', 'This account is deactivated.');
        }

        if (!$account && !$user->socialAccounts()->where('provider', $provider)->exists()) {
            SocialAccount::updateOrCreate(['user_id' => $user->id, 'provider' => $provider], ['provider_id' => $id]);
            Security::record('social_linked', "$name connected by sign-in", $user);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        $this->recordLoginHistory($user->id, $provider);

        return redirect()->intended($user->isStaff() ? route('admin.dashboard') : route('account'));
    }

    private function driver(string $provider)
    {
        $driver = Socialite::driver($provider);

        return $provider === 'google' ? $driver->enablePKCE() : $driver;
    }

    private function configured(string $provider): bool
    {
        $id = (string) config("services.$provider.client_id");
        $secret = (string) config("services.$provider.client_secret");

        return $id !== '' && $secret !== '' && !str_starts_with($id, 'your-') && !str_starts_with($secret, 'your-');
    }
}
