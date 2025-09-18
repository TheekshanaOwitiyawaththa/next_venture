<?php
// app/Mail/OrderStatusMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
        $this->onQueue('notifications');
    }

    public function build()
    {
        return $this->subject("Order #{$this->payload['order_id']} {$this->payload['status']}")
            ->view('emails.order_status')
            ->with(['p' => $this->payload]);
    }
}
