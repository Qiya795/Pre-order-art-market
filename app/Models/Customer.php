<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'full_name',
        'email',
        'whatsapp',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getGmailComposeUrlAttribute(): string
    {
        return 'https://mail.google.com/mail/?'.http_build_query([
            'view' => 'cm',
            'fs' => '1',
            'to' => $this->email,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function getWhatsappChatUrlAttribute(): ?string
    {
        $number = preg_replace('/\D+/', '', $this->whatsapp);

        if ($number === '') {
            return null;
        }

        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62'.$number;
        }

        return 'https://wa.me/'.$number;
    }
}
