<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'email',
        'status',
    ];

    // Relations
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return config('customer.statuses')[$this->status]['label'] ?? 'Unknown';
    }
    
    public function getStatusColorAttribute(): string
    {
        return config('customer.statuses')[$this->status]['color'] ?? '#6b7280';
    }
    
    
    public function getStatusClassAttribute(): string
    {
        return config('customer.statuses')[$this->status]['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    }
}
