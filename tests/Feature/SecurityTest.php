<?php

namespace Tests\Feature;

use App\Models\AuthSession;
use App\Models\Order;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Razorpay;
use App\Services\SessionSecurity;
use App\Services\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct horse battery staple';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function user(string $role = 'user', array $extra = []): User
    {
        return User::create($extra + ['name' => 'T', 'email' => $role . uniqid() . '@example.com', 'password' => self::PASSWORD,
            'role' => $role, 'admin_level' => $role === 'super_admin' ? 'super' : null, 'is_active' => true]);
    }

    private function login(User $user, array $extra = [])
    {
        return $this->post('/login', $extra + ['email' => $user->email, 'password' => self::PASSWORD]);
    }

    /** Forget who the last request was, like a separate browser. */
    private function newBrowser(): void
    {
        $this->flushSession();
        Auth::forgetGuards();
    }

    public function test_totp_matches_the_rfc_6238_vectors(): void
    {
        $totp = new Totp();
        $secret = $totp->encode('12345678901234567890');
        foreach ([59 => '94287082', 1111111109 => '07081804', 1234567890 => '89005924', 2000000000 => '69279037'] as $time => $code) {
            $this->assertSame($code, $totp->code($secret, intdiv($time, 30), 8));
        }
    }

    public function test_sign_up_rules(): void
    {
        $base = ['name' => 'N', 'email' => 'New@Example.com', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $this->post('/register', ['password' => 'short-pass1', 'password_confirmation' => 'short-pass1'] + $base)->assertSessionHasErrors('password');
        $this->post('/register', $base + ['role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->post('/register', $base + ['website' => 'spam'])->assertSessionHasErrors('website');
        $long = str_repeat('a', 73);
        $this->post('/register', ['password' => $long, 'password_confirmation' => $long] + $base)->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
        $this->post('/register', $base)->assertRedirect('/profile');
        $this->assertSame('user', User::where('email', 'new@example.com')->value('role'));
    }

    public function test_sign_up_is_limited_per_hour(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', []);
        }
        $this->post('/register', [])->assertStatus(429);
    }

    public function test_failed_logins_are_limited_and_look_the_same_for_unknown_emails(): void
    {
        $user = $this->user();
        $this->login($user, ['password' => 'wrong'])->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);
        for ($i = 0; $i < 4; $i++) {
            $this->login($user, ['password' => 'wrong']);
        }
        $this->login($user)->assertStatus(429)->assertHeader('Retry-After');
        $this->assertGuest();
        $this->travel(2)->minutes();
        $this->login($user)->assertRedirect('/profile');
    }

    public function test_idle_and_absolute_timeouts_end_the_session(): void
    {
        $user = $this->user();
        $this->login($user);
        $this->travel(29)->minutes();
        $this->get('/profile')->assertOk();
        $this->travel(31)->minutes();
        $this->get('/profile')->assertRedirect('/login');
        $this->assertGuest();

        $this->newBrowser();
        $this->login($user);
        for ($i = 0; $i < 28; $i++) { // active all along, past 12 hours
            $this->travel(25)->minutes();
            $this->get('/profile');
        }
        $this->get('/profile')->assertOk();
        $this->travel(25)->minutes();
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_background_polling_does_not_extend_a_session(): void
    {
        $this->login($this->user());
        for ($i = 0; $i < 6; $i++) {
            $this->travel(5)->minutes();
            $this->getJson('/session/status');
        }
        $this->travel(1)->minutes();
        $this->getJson('/session/status')->assertUnauthorized();
    }

    public function test_only_three_customer_sessions_and_revocation_works(): void
    {
        $user = $this->user();
        for ($i = 0; $i < 4; $i++) {
            $this->newBrowser();
            $this->login($user);
        }
        $this->assertSame(3, AuthSession::whereNull('revoked_at')->count());

        $this->delete('/profile/sessions')->assertRedirect();
        $this->assertSame(1, AuthSession::whereNull('revoked_at')->count());
        $this->get('/profile/security')->assertOk()->assertSee('This device')->assertHeader('Cache-Control', 'no-store, private');

        AuthSession::query()->update(['revoked_at' => now()]);
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_one_user_cannot_revoke_another_users_session(): void
    {
        $victim = $this->user();
        $this->login($victim);
        $id = AuthSession::first()->id;
        $this->newBrowser();
        $this->login($this->user());
        $this->delete("/profile/sessions/$id")->assertNotFound();
        $this->assertNull(AuthSession::find($id)->revoked_at);
    }

    public function test_a_deactivated_account_is_signed_out_at_once(): void
    {
        $user = $this->user();
        $this->login($user);
        $user->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->get('/profile')->assertRedirect('/login');
        $this->newBrowser();
        $this->login($user)->assertSessionHasErrors('email');
    }

    public function test_admin_must_set_up_and_pass_two_step_verification(): void
    {
        config(['security.admin.mfa_required' => true]);
        $admin = $this->user('super_admin');
        $this->login($admin, ['remember' => 1])->assertRedirect('/admin');
        $this->assertFalse((bool) AuthSession::first()->remember);
        $this->get('/admin')->assertRedirect('/two-step/setup');
        $this->getJson('/api/admin/dashboard')->assertForbidden();

        $this->get('/two-step/setup')->assertOk();
        $secret = session('mfa_setup');
        $this->post('/two-step/setup', ['code' => '000000x'])->assertSessionHasErrors('code');
        $page = $this->post('/two-step/setup', ['code' => (new Totp())->code($secret, intdiv(now()->timestamp, 30))])->assertOk();
        preg_match_all('/<code>([A-Z0-9]{5}-[A-Z0-9]{5})<\/code>/', $page->getContent(), $codes);
        $this->assertCount(8, $codes[1]);
        $this->get('/admin')->assertOk();
        $this->assertStringNotContainsString($secret, \DB::table('users')->value('two_factor_secret'));

        // Second browser: password alone is not enough and does not displace the first session.
        $first = AuthSession::first();
        $this->newBrowser();
        $this->login($admin);
        $this->assertNull($first->fresh()->revoked_at);
        $this->get('/admin')->assertRedirect('/two-step');
        $this->travel(1)->minutes();
        $this->post('/two-step', ['code' => $codes[1][0]])->assertRedirect('/admin');
        $this->assertNotNull($first->fresh()->revoked_at, 'admins keep one session');

        // A recovery code works once only.
        $this->newBrowser();
        $this->login($admin);
        $this->post('/two-step', ['code' => $codes[1][0]])->assertSessionHasErrors('code');
        $this->delete('/profile/two-step')->assertRedirect('/two-step');
    }

    public function test_five_wrong_codes_end_the_sign_in(): void
    {
        $user = $this->user();
        $user->forceFill(['two_factor_enabled' => true, 'two_factor_secret' => (new Totp())->secret()])->save();
        $this->login($user);
        $this->get('/profile')->assertRedirect('/two-step');
        for ($i = 0; $i < 4; $i++) {
            $this->post('/two-step', ['code' => 'abc'])->assertSessionHasErrors('code');
        }
        $this->post('/two-step', ['code' => 'abc'])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sensitive_admin_actions_need_a_recent_password(): void
    {
        $admin = $this->user('super_admin');
        $this->actingAs($admin)->withSession(['av_confirmed_at' => now()->subHour()->timestamp]);
        $this->getJson('/api/admin/export/users')->assertStatus(423);
        $this->post('/confirm-password', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/confirm-password', ['password' => self::PASSWORD])->assertRedirect();
        $this->get('/api/admin/export/users')->assertOk();
    }

    public function test_staff_cannot_export_customer_data(): void
    {
        $staff = $this->user('admin', ['admin_level' => 'staff']);
        $this->actingAs($staff)->getJson('/api/admin/export/users')->assertForbidden();
        $this->actingAs($staff)->getJson('/api/admin/login-history')->assertForbidden();
    }

    public function test_csv_export_defuses_formulas(): void
    {
        $this->user('user', ['name' => '=HYPERLINK("http://evil")']);
        $this->actingAs($this->user('super_admin'))->get('/api/admin/export/users')->assertSee("'=HYPERLINK", false);
    }

    public function test_password_reset_signs_out_every_device(): void
    {
        $user = $this->user();
        $this->login($user);
        $this->newBrowser();
        Cache::put("reset:{$user->email}", ['code' => Hash::make('123456'), 'tries' => 0, 'expires' => now()->addMinutes(30)->timestamp], 1800);
        $new = ['email' => $user->email, 'code' => '123456', 'password' => 'a brand new long phrase', 'password_confirmation' => 'a brand new long phrase'];
        $this->post('/reset-password', $new)->assertRedirect('/login');
        $this->assertSame(0, AuthSession::whereNull('revoked_at')->count());
        $this->post('/reset-password', $new)->assertSessionHasErrors('code'); // single use
    }

    private function google(array $raw): void
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $social = (new SocialUser())->setRaw($raw)->map(['id' => $raw['sub'], 'email' => $raw['email'], 'name' => 'G']);
        $driver = \Mockery::mock();
        $driver->shouldReceive('enablePKCE')->andReturnSelf();
        $driver->shouldReceive('user')->andReturn($social);
        $factory = \Mockery::mock();
        $factory->shouldReceive('driver')->andReturn($driver);
        Socialite::swap($factory);
    }

    public function test_google_links_only_a_verified_email_to_a_verified_account(): void
    {
        // An account whose email was never verified (could be pre-registered by someone else) is not taken over.
        $user = $this->user('user', ['email' => 'owner@example.com', 'email_verified_at' => null]);
        $this->google(['sub' => '1', 'email' => 'owner@example.com', 'email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHas('error');
        $this->assertGuest();
        $this->assertSame(0, SocialAccount::count());

        // Google saying the email is not verified never links.
        $user->markEmailAsVerified();
        $this->google(['sub' => '1', 'email' => 'owner@example.com', 'email_verified' => false]);
        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertSame(0, SocialAccount::count());

        // Verified on both sides: linked, role untouched.
        $this->google(['sub' => '1', 'email' => 'owner@example.com', 'email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect('/profile');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, SocialAccount::where('user_id', $user->id)->count());
        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_google_login_takes_an_admin_to_the_dashboard_without_changing_the_role(): void
    {
        $admin = $this->user('super_admin', ['email' => 'owner@example.com']);
        $admin->markEmailAsVerified();
        $this->google(['sub' => '9', 'email' => 'owner@example.com', 'email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertSame('super_admin', $admin->fresh()->role);

        // With two-step on (the default) the admin is sent to set it up first; locally it can be off.
        $this->get('/profile')->assertRedirect();
        config(['security.admin.mfa_required' => false]);
        $this->get('/profile')->assertOk()->assertSee('Admin Dashboard');
        auth()->logout();
        $this->actingAs($this->user())->get('/profile')->assertOk()->assertDontSee('Admin Dashboard');
    }

    public function test_google_sign_up_is_always_a_customer_and_needs_a_verified_email(): void
    {
        $this->google(['sub' => '2', 'email' => 'kushaldoshi26@gmail.com', 'email_verified' => false]);
        $this->get('/auth/google/callback')->assertSessionHas('error');
        $this->assertSame(0, User::count());

        $this->google(['sub' => '2', 'email' => 'kushaldoshi26@gmail.com', 'email_verified' => true]);
        $this->get('/auth/google/callback')->assertRedirect('/profile');
        $this->assertSame('user', User::first()->role);
        $this->assertTrue(User::first()->hasVerifiedEmail());
    }

    private function paidSetup(): Order
    {
        config(['services.razorpay' => ['enabled' => true, 'key' => 'k', 'secret' => 's', 'webhook_secret' => 'w']]);

        return $this->user()->orders()->create(['total_amount' => 250, 'status' => 'pending', 'payment_status' => 'pending', 'payment_method' => 'razorpay', 'razorpay_order_id' => 'order_A']);
    }

    private function payment(array $extra = []): array
    {
        return $extra + ['id' => 'pay_A1', 'order_id' => 'order_A', 'amount' => 25000, 'currency' => 'INR', 'status' => 'captured'];
    }

    private function webhook(array $payment, string $event = 'payment.captured', string $secret = 'w')
    {
        $body = json_encode(['event' => $event, 'payload' => ['payment' => ['entity' => $payment]]]);

        return $this->call('POST', '/api/payment/webhook', [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret), 'CONTENT_TYPE' => 'application/json'], $body);
    }

    public function test_webhook_checks_signature_amount_and_currency(): void
    {
        $order = $this->paidSetup();
        $this->webhook($this->payment(), 'payment.captured', 'bad')->assertStatus(400);
        foreach ([['amount' => 100], ['currency' => 'USD'], ['order_id' => 'order_B'], ['status' => 'authorized']] as $wrong) {
            $this->webhook($this->payment($wrong))->assertOk();
            $this->assertSame('pending', $order->fresh()->payment_status);
        }
        $this->webhook($this->payment())->assertOk();
        $this->webhook($this->payment())->assertOk(); // duplicate
        $this->webhook($this->payment(), 'payment.failed')->assertOk(); // late, out of order
        $this->assertSame(['paid', 'processing'], [$order->fresh()->payment_status, $order->fresh()->status]);
    }

    public function test_money_for_a_cancelled_order_does_not_reopen_it(): void
    {
        $order = $this->paidSetup();
        $order->update(['status' => 'cancelled']);
        $this->webhook($this->payment());
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment_needs_refund']);
    }

    public function test_browser_callback_asks_razorpay_before_marking_paid(): void
    {
        $order = $this->paidSetup();
        $body = ['razorpay_payment_id' => 'pay_A1', 'razorpay_signature' => hash_hmac('sha256', 'order_A|pay_A1', 's')];
        Http::fake(['*' => Http::sequence()->push($this->payment(['amount' => 100]))->push($this->payment())]);
        $this->actingAs($order->user)->post("/orders/{$order->id}/verify", $body)->assertSessionHasErrors('payment');
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->actingAs($order->user)->post("/orders/{$order->id}/verify", $body)->assertRedirect();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_online_payment_is_off_unless_enabled(): void
    {
        config(['services.razorpay' => ['enabled' => false, 'key' => 'k', 'secret' => 's', 'webhook_secret' => null]]);
        $this->assertFalse(Razorpay::enabled());
    }

    public function test_security_headers(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Content-Security-Policy');
    }
}
