<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class FinalizeOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;
    public bool $success;

    public function __construct(int $orderId, bool $success)
    {
        $this->orderId = $orderId;
        $this->success = $success;
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $order = Order::with(['orderItems.product'])->lockForUpdate()->find($this->orderId);
            if (!$order || in_array($order->status, ['completed','failed'])) return;

            if ($this->success) {
                $order->update(['status' => 'completed']);

                // analytics: revenue +1 order + leaderboard
                \App\Support\Analytics::incForOrder($order->customer_id, (float)$order->total, now());

                // async notification
                \App\Jobs\SendOrderNotificationJob::dispatch($order->id, 'success')->onQueue('notifications');
            } else {
                $order->update(['status' => 'failed']);

                // rollback stock
                foreach ($order->orderItems as $oi) {
                    $oi->product->increment('stock', $oi->quantity);
                    $oi->update(['status' => 'cancelled']);
                }

                \App\Jobs\SendOrderNotificationJob::dispatch($order->id, 'failed')->onQueue('notifications');
            }
        });
    }
}
