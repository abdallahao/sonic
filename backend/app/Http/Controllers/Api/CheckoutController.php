<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(Request $request, CheckoutService $checkout): JsonResponse
    {
        if ($request->hasHeader('Idempotency-Key')) {
            $key = trim((string) $request->header('Idempotency-Key'));
            if ($request->has('idempotency_key') && $key !== $request->input('idempotency_key')) {
                throw ValidationException::withMessages(['idempotency_key' => ['Conflicting idempotency keys.']]);
            }
            $request->merge(['idempotency_key' => $key]);
        }
        $data = $request->validate([
            'address_book_id' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'max:255'],
            'coupon_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'offer_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        // Buyer identity always comes from the authenticated token, never the payload.
        $result = $checkout->checkout(
            $request->user(),
            (int) $data['address_book_id'],
            (string) $data['idempotency_key'],
            isset($data['coupon_code']) ? (string) $data['coupon_code'] : null,
            isset($data['offer_id']) ? (int) $data['offer_id'] : null,
        );

        return response()->json($result['order'], $result['replayed'] ? 200 : 201);
    }
}
