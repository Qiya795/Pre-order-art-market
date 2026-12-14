<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PreorderPeriod extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'banner_image',
        'start_at',
        'end_at',
        'is_published',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_published) {
            return 'Belum Dipublikasikan';
        }

        $now = Carbon::now('Asia/Jakarta');

        if ($now->lt($this->start_at)) {
            return 'Belum Dibuka';
        }

        if ($now->lt($this->end_at)) {
            return 'PO Dibuka';
        }

        return 'PO Ditutup';
    }

    public function isOpen(): bool
    {
        return $this->is_published && Carbon::now('Asia/Jakarta')->betweenIncluded($this->start_at, $this->end_at);
    }
}
