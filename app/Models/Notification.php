<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'order_id',
        'customer_id',
        'channel',
        'message',
        'status',
    ];

    // Relations
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }


    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return config('notification.statuses')[$this->status]['label'] ?? 'Unknown';
    }

    public function getStatusColorAttribute(): string
    {
        return config('notification.statuses')[$this->status]['color'] ?? '#6b7280';
    }

    public function getStatusClassAttribute(): string
    {
        return config('notification.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }
    
}
