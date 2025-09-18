<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/view/kpis', function () {
    return response()->json([
        'kpis' => \App\Support\Analytics::getDailyKpis(),
        'top_customers' => \App\Support\Analytics::leaderboardTop(10),
    ]);
});
Route::post('/orders/{order}/refunds', function ($order, Request $request) {
    $amount = (float) $request->input('amount');
    $key = $request->input('key', 'refund-'.Str::uuid()->toString());
    \App\Jobs\ProcessRefundJob::dispatch((int)$order, $amount, $key)->onQueue('refunds');
    return response()->json(['queued' => true, 'key' => $key]);
});
