<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['user_id', 'total_amount', 'status', 'payment_status', 'payment_method', 'transaction_id', 'razorpay_order_id',
        'discount_amount', 'coupon_code', 'ship_name', 'ship_phone', 'ship_address', 'ship_city', 'ship_state', 'ship_pincode'];

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending', 'processing'], true) && $this->payment_status !== 'paid';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
