<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $data;

    public function __construct(array $data) { $this->data = $data; }

    public function handle(): void
    {
        DB::transaction(function () {
            // 1) Create/Upsert order shell (idempotency via external_id)
            $order = Order::firstOrCreate(
                ['external_id' => $this->data['order_id']],
                [
                    'customer_id' => $this->data['customer_id'],
                    'total'       => $this->data['total'],
                    'status'      => 'pending',
                    'meta'        => $this->data,
                ]
            );

            // If already completed/failed, skip re-processing
            if (in_array($order->status, ['completed','failed'])) {
                Log::info("Order {$order->id} already {$order->status}, skipping.");
                return;
            }

            // 2) Reserve stock + create items
            foreach ($this->data['items'] as $it) {
                $product = Product::lockForUpdate()->findOrFail($it['product_id']);

                if ($product->stock < (int)$it['quantity']) {
                    // Not enough stock → mark failed and bail
                    $order->update(['status' => 'failed']);
                    throw new \RuntimeException("Insufficient stock for product {$product->id}");
                }

                $product->decrement('stock', (int)$it['quantity']);

                $orderItem = OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $product->id,
                    'quantity'   => (int)$it['quantity'],
                    'price'      => $product->price,
                    'status'     => 'reserved',
                ]);

                StockReservation::create([
                    'order_item_id' => $orderItem->id,
                    'quantity'      => (int)$it['quantity'],
                    'status'        => 'reserved',
                ]);
            }

            // 3) Simulate payment (record transaction)
            $success = (bool) random_int(0, 1);

            Transaction::create([
                'order_id' => $order->id,
                'gateway'  => 'mock_gateway',
                'amount'   => $order->total,
                'status'   => $success ? 'success' : 'failed',
                'meta'     => ['simulation' => true],
            ]);

            // 4) Finalize or rollback
            if ($success) {
                $order->update(['status' => 'completed']);
                // TODO: dispatch KPI + leaderboard update & notification
            } else {
                $order->update(['status' => 'failed']);
                foreach ($order->orderItems as $oi) {
                    $oi->product->increment('stock', $oi->quantity); // rollback
                    $oi->update(['status' => 'cancelled']);
                }
                // TODO: dispatch failure notification
            }
        });
    }
}
