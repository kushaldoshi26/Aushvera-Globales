<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $extra = []): Product
    {
        return Product::create($extra + ['name' => 'Ashvattha Classic', 'description' => 'Drops', 'price' => 100, 'stock' => 5, 'track_inventory' => true, 'is_active' => true]);
    }

    private function user(array $extra = []): User
    {
        return User::create($extra + ['name' => 'Test', 'email' => 'u' . uniqid() . '@example.com', 'password' => 'long-test-passphrase-1', 'role' => 'user', 'is_active' => true]);
    }

    private function checkout(User $user, array $extra = [])
    {
        return $this->actingAs($user)->post('/checkout', $extra + [
            'payment_method' => 'cod', 'ship_name' => 'A', 'ship_phone' => '9876543210', 'ship_address' => 'Road 1',
            'ship_city' => 'Gandhidham', 'ship_state' => 'Gujarat', 'ship_pincode' => '370201',
        ]);
    }

    public function test_public_pages_load(): void
    {
        $p = $this->product();
        foreach (['/', '/products', '/products?search=ash&sort=price_low', "/product?id={$p->id}", '/cart', '/about', '/philosophy', '/ritual', '/contact', '/terms', '/privacy', '/login', '/register', '/forgot-password', '/reset-password', '/up'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/product?id=999')->assertNotFound();
        $this->get('/checkout')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_register_login_and_profile(): void
    {
        $this->post('/register', ['name' => 'New', 'email' => 'new@example.com', 'password' => 'long-test-passphrase-1', 'password_confirmation' => 'long-test-passphrase-1'])->assertRedirect('/profile');
        $this->get('/profile')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'long-test-passphrase-1'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_order_uses_server_prices_coupon_and_stock(): void
    {
        $p = $this->product();
        Coupon::create(['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        $user = $this->user();

        $this->checkout($user, ['cart' => json_encode([['id' => $p->id, 'qty' => 2, 'price' => 1]]), 'coupon' => 'save10'])->assertRedirect();
        $order = $user->orders()->first();
        $this->assertEquals(180, $order->total_amount);
        $this->assertEquals(3, $p->fresh()->stock);
        $this->actingAs($user)->get("/orders/{$order->id}")->assertOk();
        $this->actingAs($this->user())->get("/orders/{$order->id}")->assertNotFound();
        $this->actingAs($user)->post("/orders/{$order->id}/cancel")->assertRedirect();
        $this->assertEquals(5, $p->fresh()->stock);
    }

    public function test_cannot_order_more_than_stock_or_pay_without_gateway(): void
    {
        $p = $this->product();
        $user = $this->user();
        $this->checkout($user, ['cart' => json_encode([['id' => $p->id, 'qty' => 9]])])->assertSessionHasErrors('cart');
        $this->checkout($user, ['cart' => json_encode([['id' => $p->id, 'qty' => 1]]), 'payment_method' => 'razorpay'])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, $user->orders()->count());
    }

    public function test_removed_unsafe_endpoints_are_gone(): void
    {
        $user = $this->user();
        $this->postJson('/api/otp/generate', ['email' => $user->email])->assertNotFound();
        $this->postJson('/api/oauth/callback', ['token' => 'x'])->assertNotFound();
        $this->actingAs($user)->postJson('/api/orders/1/pay')->assertNotFound();
        $this->get('/auth/google/debug')->assertNotFound();
    }

    public function test_password_reset_code(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $user = $this->user();
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        $this->post('/reset-password', ['email' => $user->email, 'code' => '000000', 'password' => 'another-long-passphrase', 'password_confirmation' => 'another-long-passphrase'])->assertSessionHasErrors('code');
    }

    public function test_admin_pages_upload_and_staff_is_read_only(): void
    {
        $admin = $this->user(['role' => 'super_admin', 'admin_level' => 'super']);
        $p = $this->product();
        foreach (['', '/products', '/orders', '/users', '/reviews', '/categories', '/coupons', '/subscriptions', '/emails', '/banners', '/register', '/login-history'] as $path) {
            $this->actingAs($admin)->get('/admin' . $path)->assertOk();
        }
        $this->actingAs($admin)->getJson('/api/admin/dashboard')->assertOk();

        $this->actingAs($admin)->post("/api/admin/products/{$p->id}", ['_method' => 'PUT', 'image_file' => UploadedFile::fake()->image('x.png', 2000, 1000)], ['Accept' => 'application/json'])->assertOk();
        $this->assertStringStartsWith('media/', $p->fresh()->image);
        $this->get('/' . $p->fresh()->image)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $staff = $this->user(['role' => 'admin', 'admin_level' => 'staff']);
        $this->actingAs($staff)->deleteJson("/api/admin/products/{$p->id}")->assertForbidden();
    }
}
