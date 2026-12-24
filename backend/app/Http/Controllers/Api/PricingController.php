<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PricingQuoteRequest;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;

class PricingController extends Controller
{
    public function quote(PricingQuoteRequest $request, PricingService $pricing): JsonResponse
    {
        $data = $request->validated();

        return response()->json($pricing->quote(
            $request->user(),
            isset($data['coupon_code']) ? (string) $data['coupon_code'] : null,
            isset($data['offer_id']) ? (int) $data['offer_id'] : null,
            $data['address_book_id'] ?? null,
        ));
    }
}
