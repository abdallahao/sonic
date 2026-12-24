<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RatingController extends Controller
{
    public function __construct(private readonly RatingService $service) {}

    public function store(Request $request, int $order): JsonResponse
    {
        // Scope to the buyer so foreign orders are hidden behind a 404.
        $record = Order::query()
            ->where('buyer_id', $request->user()->id)
            ->findOrFail($order);

        $this->service->ensureDelivered($record);

        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('pm_order_details', 'product_id')->where('order_id', $record->id),
            ],
            'rating' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string'],
        ]);

        $id = $this->service->rate($record, $request->user()->id, $data);

        return response()->json([
            'id' => (int) $id,
            'user_id' => (int) $request->user()->id,
            'order_id' => (int) $record->id,
            'product_id' => (int) $data['product_id'],
            'rating' => (int) $data['rating'],
            'feedback' => $data['feedback'] ?? null,
        ], 201);
    }
}
