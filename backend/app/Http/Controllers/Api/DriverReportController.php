<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Services\DriverReportService;
use App\Support\ApiPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverReportController extends Controller
{
    public function __construct(private readonly DriverReportService $service) {}

    // Archived driver orders are the terminal states; active work stays in live views.
    private const ARCHIVE_STATUSES = ['delivered', 'cancelled'];

    public function archive(Request $request): JsonResponse
    {
        $driver = $this->driverFor($request);

        $orders = Order::query()
            ->where('driver_id', $driver->id)
            ->whereIn('last_status', $this->service->statusIds(self::ARCHIVE_STATUSES))
            ->with(['details', 'status'])
            ->orderByDesc('id')
            ->paginate(ApiPage::size($request));

        $deliveredAt = $this->service->deliveredTimes($driver->id, $orders->pluck('id')->all());

        return ApiPage::response($orders, $orders
            ->map(fn (Order $order): array => $this->present($order, $deliveredAt[$order->id] ?? null))
            ->values());
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $driver = $this->driverFor($request);

        $record = Order::query()
            ->where('driver_id', $driver->id)
            ->with(['details', 'status'])
            ->findOrFail($order);

        $deliveredAt = $this->service->deliveredTimes($driver->id, [$record->id]);

        return response()->json($this->present($record, $deliveredAt[$record->id] ?? null));
    }

    public function reports(Request $request): JsonResponse
    {
        return response()->json($this->service->totals($this->driverFor($request)->id));
    }

    private function driverFor(Request $request): Driver
    {
        $user = $request->user();

        abort_unless($user->hasRole('Driver', 'web'), 403, 'Driver role required.');

        $driver = Driver::query()->where('user_id', $user->id)->first();

        abort_unless($driver, 403, 'Driver profile required.');

        return $driver;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Order $order, ?string $deliveredAt): array
    {
        $order->loadMissing(['details', 'status']);

        return [
            'id' => (int) $order->id,
            'buyer_id' => (int) $order->buyer_id,
            'seller_id' => (int) $order->seller_id,
            'driver_id' => $order->driver_id !== null ? (int) $order->driver_id : null,
            'address_book_id' => (int) $order->address_book_id,
            'location' => $order->location,
            'total' => $order->total,
            'delivery_fee' => $order->delivery_fee,
            'after_discount' => $order->after_discount,
            'last_status' => (int) $order->last_status,
            'order_status' => $order->status?->code,
            'checkout_status' => $order->checkout_status,
            'idempotency_key' => $order->idempotency_key,
            'order_driver_reach_time' => $order->order_driver_reach_time,
            'delivered_at' => $deliveredAt,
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
