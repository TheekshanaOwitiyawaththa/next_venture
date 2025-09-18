<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyKpi extends Model
{
    protected $fillable = [
        'date',
        'revenue',
        'order_count',
        'average_order_value',
    ];

    protected $casts = [
        'date' => 'date',
        'revenue' => 'decimal:2',
        'average_order_value' => 'decimal:2',
    ];
}
