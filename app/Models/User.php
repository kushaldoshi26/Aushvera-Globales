<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property \App\Models\Cart $cart
 * @property \Illuminate\Database\Eloquent\Collection|\App\Models\Order[] $orders
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    protected $appends = ['admin_role'];

    public function getAdminRoleAttribute()
    {
        if ($this->role === 'super_admin') {
            return 'super_admin';
        }
        return match ($this->admin_level) {
            'super' => 'super_admin',
            'manager' => 'manager',
            'staff' => 'support',
            default => null,
        };
    }

    public function setAdminRoleAttribute($value)
    {
        if ($value === 'super_admin') {
            $this->attributes['admin_level'] = 'super';
        } elseif ($value === 'manager') {
            $this->attributes['admin_level'] = 'manager';
        } elseif ($value === 'support') {
            $this->attributes['admin_level'] = 'staff';
        } else {
            $this->attributes['admin_level'] = null;
        }
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'is_deletable',
        'last_login_at',
        'phone',
        'dob',
        'gender',
        'pincode',
        'city',
        'state',
        'address',
        'oauth_provider',
        'oauth_id',
        'admin_level',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_step',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'is_deletable'      => 'boolean',
            'last_login_at'     => 'datetime',
            'two_factor_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_verified_at' => 'datetime',
            'remember_expires_at' => 'datetime',
        ];
    }

    // Relationships
    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function activeSubscription()
    {
        try {
            return $this->hasOne(UserSubscription::class)
                ->where('status', 'active')
                ->where(function($q) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
                })
                ->latest();
        } catch (\Exception $e) {
            return $this->hasOne(UserSubscription::class)->whereRaw('1 = 0'); // empty result
        }
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function authSessions()
    {
        return $this->hasMany(AuthSession::class);
    }

    /** Anyone who can open the admin panel. */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    // role helpers
    public function isSuperAdmin()
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }
}
