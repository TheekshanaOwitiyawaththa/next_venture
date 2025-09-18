<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusConfig = config("order.statuses.{$this->status}");

        return [
            'id'          => $this->id,
            'order_code'  => $this->order_code,
            'customer_id' => $this->customer_id,
            'amount'      => $this->amount,
            'status'      => [
                'code'  => $this->status,
                'label' => $statusConfig['label'] ?? 'Unknown',
                'color' => $statusConfig['color'] ?? '#9ca3af',
                'class' => $statusConfig['class'] ?? 'bg-gray-100 text-gray-800 border-gray-300',
            ],
            'created_at'  => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'  => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
