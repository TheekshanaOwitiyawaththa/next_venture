<?php
namespace App\Jobs;

use App\Models\Order;
use App\Models\Refund;
use App\Support\Analytics;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessRefundJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;
    public float $amount;
    public string $idempotencyKey;

    public $queue = 'refunds';
    public $tries = 3;
    public $backoff = [10, 30, 120];

    /**
     * @param string $idempotencyKey Must be unique per logical refund request
     */
    public function __construct(int $orderId, float $amount, string $idempotencyKey)
    {
        $this->orderId        = $orderId;
        $this->amount         = $amount;
        $this->idempotencyKey = $idempotencyKey;
    }

    public function handle(): void
    {
        // Serialize concurrent refunds for the same order
        DB::transaction(function () {
            // Lock the order row
            $order = Order::lockForUpdate()->findOrFail($this->orderId);

            // Only allow refunds on completed orders (tweak if you want)
            if ($order->status !== 'completed') {
                throw new \RuntimeException("Order {$order->id} is not refundable (status: {$order->status}).");
            }

            // Idempotency: if a refund with this key already exists, exit safely
            if (Refund::where('order_id', $order->id)
                ->where(function ($q) {
                    // Option A (recommended): dedicated column
                    $q->where('idempotency_key', $this->idempotencyKey);
                    // If you chose Option B (status-as-key), use this instead:
                    // $q->where('status', $this->idempotencyKey);
                })->exists()) {
                return; // already processed
            }

            // Lock existing refund rows so concurrent sums are serialized
            Refund::where('order_id', $order->id)->lockForUpdate()->get();

            $refunded = (float) Refund::where('order_id', $order->id)->sum('amount');
            $remaining = (float) $order->total - $refunded;

            if ($this->amount <= 0.0) {
                throw new \RuntimeException('Refund amount must be positive.');
            }
            if ($this->amount > $remaining + 1e-6) {
                throw new \RuntimeException("Refund exceeds remaining amount. Remaining: {$remaining}");
            }

            // Create the refund row (unique (order_id, idempotency_key) prevents double-count on retries)
            try {
                $refund = Refund::create([
                    'order_id'        => $order->id,
                    'amount'          => $this->amount,
                    // Option A: dedicated idempotency_key column
                    'idempotency_key' => $this->idempotencyKey,
                    // Option B: use 'status' column to store the key instead
                    // 'status'          => $this->idempotencyKey,
                    'status'          => 'processed',
                ]);
            } catch (QueryException $e) {
                // Likely unique-key race; treat as already processed
                return;
            }

            // Realtime analytics update in Redis
            Analytics::decForRefund($order->customer_id, $this->amount, now());

            // If you want to notify about refunds, you can queue a notification here:
            // \App\Jobs\SendOrderNotificationJob::dispatch($order->id, 'refunded', 'log')->onQueue('notifications');
        });
    }
}
