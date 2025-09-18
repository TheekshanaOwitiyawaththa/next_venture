<?php

namespace App\Console\Commands;

use App\Jobs\ProcessRefundJob;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class QueueRefundCommand extends Command
{
    protected $signature = 'refunds:queue {order_id} {amount} {--key=}';
    protected $description = 'Queue a refund for an order (partial or full), idempotent via --key';

    public function handle()
    {
        $orderId = (int) $this->argument('order_id');
        $amount  = (float) $this->argument('amount');
        $key     = $this->option('key') ?: ('refund-'.Str::uuid()->toString());

        \App\Jobs\ProcessRefundJob::dispatch($orderId, $amount, $key)->onQueue('refunds');

        $this->info("Refund queued: order={$orderId} amount={$amount} key={$key}");
        return self::SUCCESS;
    }
}
