<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'price',
        'stock',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    // Relations
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return config('product.statuses')[$this->status]['label'] ?? 'Unknown';
    }
    
    public function getStatusColorAttribute(): string
    {
        return config('product.statuses')[$this->status]['color'] ?? '#6b7280';
    }
    
    
    public function getStatusClassAttribute(): string
    {
        return config('product.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }
}
