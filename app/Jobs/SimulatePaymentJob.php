<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SimulatePaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;

    public function __construct(int $orderId) { $this->orderId = $orderId; }

    public function handle(): void
    {
        $order = Order::find($this->orderId);
        if (!$order || in_array($order->status, ['completed','failed'])) return;

        $success = (bool) random_int(0, 1);

        Transaction::create([
            'order_id' => $order->id,
            'gateway'  => 'mock_gateway',
            'amount'   => $order->total,
            'status'   => $success ? 'success' : 'failed',
            'meta'     => ['simulation' => true],
        ]);

        FinalizeOrderJob::dispatch($order->id, $success)->onQueue('orders');
    }
}
