<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $orderId;
    public string $status;     // 'success' | 'failed'
    public string $channel;    // 'log' | 'mail'

    public $tries = 3;
    public $backoff = [5, 15, 60]; // seconds

    public function __construct(int $orderId, string $status, string $channel = 'log')
    {
        $this->orderId = $orderId;
        $this->status  = $status;
        $this->channel = $channel;
    }

    public function handle(): void
    {
        $order = Order::with('customer')->findOrFail($this->orderId);

        $payload = [
            'order_id'    => $order->id,
            'customer_id' => $order->customer_id,
            'status'      => $this->status,
            'total'       => $order->total,
        ];

        // create a history row first (status = queued)
        $history = Notification::create([
            'order_id'    => $order->id,
            'customer_id' => $order->customer_id,
            'channel'     => $this->channel,
            'message'     => json_encode($payload),
            'status'      => 'queued',
        ]);
        $mailto = env('MAIL_TO');
        try {
            if ($this->channel === 'mail') {
                // send email (see section 2 for the Mailable + .env)
                Mail::to($mailto)->send(new \App\Mail\OrderStatusMail($payload));
            } else {
                // log channel (default)
                Log::info('Order notification', $payload);
            }

            $history->update(['status' => 'sent']);
        } catch (\Throwable $e) {
            $history->update(['status' => 'failed']);
            throw $e; // let the job retry
        }
    }
}
