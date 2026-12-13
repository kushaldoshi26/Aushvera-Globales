<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('coupon_code')->nullable();
            $table->string('ship_name')->nullable();
            $table->string('ship_phone', 20)->nullable();
            $table->text('ship_address')->nullable();
            $table->string('ship_city')->nullable();
            $table->string('ship_state')->nullable();
            $table->string('ship_pincode', 10)->nullable();
        });

        if (!Schema::hasColumn('products', 'is_active')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('mime', 50);
            $table->longText('data');
            $table->timestamp('created_at')->nullable();
        });

        // Older seeders created admin accounts with passwords that are visible in
        // the git history. Lock any account that still uses one of them.
        $defaults = [
            'manager@aushvera.com' => 'Manager@123',
            'staff@aushvera.com' => 'Staff@123',
            'admin@aushvera.com' => 'admin123',
        ];

        foreach ($defaults as $email => $password) {
            $user = DB::table('users')->where('email', $email)->first();
            if ($user && Hash::check($password, $user->password)) {
                DB::table('users')->where('id', $user->id)->update([
                    'password' => Hash::make(Str::random(40)),
                    'is_active' => false,
                    'remember_token' => null,
                ]);
            }
        }

        // Old API tokens could have been obtained through the removed OTP route.
        DB::table('personal_access_tokens')->delete();
        DB::table('sessions')->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'coupon_code', 'ship_name', 'ship_phone',
                'ship_address', 'ship_city', 'ship_state', 'ship_pincode']);
        });
    }
};
