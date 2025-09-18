<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Refund extends Model
{
    protected $fillable = [
        'order_id',
        'amount',
        'status',
        'idempotency_key',
        'processed_at',
    ];

    public function setIdempotencyKeyAttribute($value)
    {
        $this->attributes['idempotency_key'] = $value ?: Str::uuid();
    }

    // Relations
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return config('refund.statuses')[$this->status]['label'] ?? 'Unknown';
    }

    public function getStatusColorAttribute(): string
    {
        return config('refund.statuses')[$this->status]['color'] ?? '#6b7280';
    }

    public function getStatusClassAttribute(): string
    {
        return config('refund.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }
}
