<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReservation extends Model
{
    protected $fillable = [
        'order_item_id',
        'quantity',
        'status',
    ];

    // Relations
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return config('stock_reservation.statuses')[$this->status]['label'] ?? 'Unknown';
    }

    public function getStatusColorAttribute(): string
    {
        return config('stock_reservation.statuses')[$this->status]['color'] ?? '#6b7280';
    }

    public function getStatusClassAttribute(): string
    {
        return config('stock_reservation.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }
}
