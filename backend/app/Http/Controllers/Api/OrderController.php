<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OrderUpdateStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderStatusService;
use App\Services\PaymentService;
use App\Support\ApiPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = Order::visibleTo($request->user())
            ->with(['details', 'status'])
            ->orderByDesc('id')
            ->paginate(ApiPage::size($request));

        return ApiPage::response($orders, $orders->map(fn (Order $order): array => $this->present($order))->values(), true);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $record = Order::visibleTo($request->user())
            ->with(['details', 'status'])
            ->findOrFail($order);

        return response()->json($this->present($record));
    }

    public function cancel(Request $request, int $order, PaymentService $payments): JsonResponse
    {
        $payments->cancel($request->user(), $order);

        return response()->json($this->present(Order::query()->where('buyer_id', $request->user()->id)->findOrFail($order)));
    }

    public function updateStatus(OrderUpdateStatusRequest $request, int $order, OrderStatusService $statuses): JsonResponse
    {
        $data = $request->validated();

        $record = Order::query()->findOrFail($order);
        $code = (string) ($data['status'] ?? $data['code']);

        $updated = $statuses->transition($record, $request->user(), $code);

        return response()->json($this->present($updated));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Order $order): array
    {
        return (new OrderResource($order))->resolve();
    }
}
