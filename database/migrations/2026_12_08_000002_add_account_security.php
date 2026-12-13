<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->boolean('remember')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('last_activity_at');
            $table->timestamp('expires_at');
            $table->timestamp('mfa_passed_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'revoked_at']);
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('provider_id');
            $table->timestamps();
            $table->unique(['provider', 'provider_id']);
            $table->unique(['user_id', 'provider']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_recovery_codes')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
            $table->timestamp('remember_expires_at')->nullable();
        });

        // The checkout code has always used this column, but no migration created it.
        if (!Schema::hasColumn('orders', 'razorpay_order_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('razorpay_order_id')->nullable()->index();
            });
        }

        // Keep people who already use Google/Facebook sign-in working.
        $seen = [];
        foreach (DB::table('users')->whereNotNull('oauth_provider')->whereNotNull('oauth_id')->orderBy('id')->get() as $user) {
            $key = $user->oauth_provider . ':' . $user->oauth_id;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            DB::table('social_accounts')->insert([
                'user_id' => $user->id, 'provider' => $user->oauth_provider, 'provider_id' => $user->oauth_id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // The old "2FA" accepted any six digits; nobody is really enrolled.
        DB::table('users')->update(['two_factor_enabled' => false, 'two_factor_secret' => null, 'two_factor_verified_at' => null, 'remember_token' => null]);

        // Everyone signs in again under the new session rules.
        DB::table('sessions')->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_sessions');
        Schema::dropIfExists('social_accounts');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_recovery_codes', 'two_factor_last_step', 'remember_expires_at']);
        });
    }
};
