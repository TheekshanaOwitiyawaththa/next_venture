<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'price',
        'status',
    ];

    // Relations
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return config('order_item.statuses')[$this->status]['label'] ?? 'Unknown';
    }

    public function getStatusColorAttribute(): string
    {
        return config('order_item.statuses')[$this->status]['color'] ?? '#6b7280';
    }

    public function getStatusClassAttribute(): string
    {
        return config('order_item.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }
}
