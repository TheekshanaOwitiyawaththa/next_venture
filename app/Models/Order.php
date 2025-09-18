<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_id',
        'customer_id',
        'total',
        'status',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'total' => 'decimal:2',
    ];

    // Relations
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
    
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
    
    
    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }
    
    
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
    
    
    public function stockReservations()
    {
        return $this->hasMany(StockReservation::class);
    }
    
    
    public function dailyKpis()
    {
        return $this->hasMany(DailyKpi::class);
    }

    // Accessors
   
    public function getStatusLabelAttribute(): string
    {
        return config('order.statuses')[$this->status]['label'] ?? 'Unknown';
    }

    public function getStatusColorAttribute(): string
    {
        return config('order.statuses')[$this->status]['color'] ?? '#6b7280';
    }

    public function getStatusClassAttribute(): string
    {
        return config('order.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }


}
