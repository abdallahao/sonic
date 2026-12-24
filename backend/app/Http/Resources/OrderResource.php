<?php

namespace App\Http\Resources;

use App\Models\OrderDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $order = $this->resource;
        $order->loadMissing(['details', 'status']);

        return [
            'id' => (int) $order->id,
            'buyer_id' => (int) $order->buyer_id,
            'seller_id' => (int) $order->seller_id,
            'driver_id' => $order->driver_id !== null ? (int) $order->driver_id : null,
            'address_book_id' => (int) $order->address_book_id,
            'location' => $order->location,
            'total' => $order->total, 'currency' => config('sonic.local.currency'),
            'delivery_fee' => $order->delivery_fee,
            'after_discount' => $order->after_discount,
            'last_status' => (int) $order->last_status,
            'order_status' => $order->status?->code,
            'checkout_status' => $order->checkout_status,
            'expires_at' => $order->expires_at?->toISOString(),
            'cancelled_at' => $order->cancelled_at?->toISOString(),
            'cancellation_reason' => $order->cancellation_reason,
            'idempotency_key' => $order->idempotency_key,
            'order_driver_reach_time' => $order->order_driver_reach_time,
            'details' => $order->details->map(fn (OrderDetail $detail): array => [
                'id' => (int) $detail->id,
                'product_id' => (int) $detail->product_id,
                'variation_id' => (int) $detail->variation_id,
                'quantity' => (int) $detail->quantity,
                'price' => $detail->price,
                'total' => $detail->total,
            ])->values()->all(),
        ];
    }
}
