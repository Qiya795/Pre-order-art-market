<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public function getOrderStatusLabelAttribute(): string
    {
        return match ($this->order_status) {
            'pending' => 'Menunggu',
            'confirmed' => 'Dikonfirmasi',
            'on_process' => 'On Process (sedang dibuat)',
            'shipping', 'shipped' => 'Shipping (sedang dikirim)',
            'delivered' => 'Delivered (sudah sampai)',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->order_status),
        };
    }

    protected $fillable = [
        'preorder_period_id',
        'customer_id',
        'order_code',
        'payment_token',
        'recipient_name',
        'recipient_whatsapp',
        'subtotal',
        'total',
        'initial_payment',
        'payment_status',
        'order_status',
        'payment_proof',
        'payment_instructions',
        'shopee_link',
        'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function preorderPeriod()
    {
        return $this->belongsTo(PreorderPeriod::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
