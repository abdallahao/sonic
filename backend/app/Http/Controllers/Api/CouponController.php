<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CouponIndexRequest;
use App\Http\Requests\Api\CouponValidateRequest;
use App\Services\CouponService;
use App\Services\PricingService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CouponController extends Controller
{
    public function index(CouponIndexRequest $request, CouponService $coupons): JsonResponse
    {
        $data = $request->validated();

        return response()->json([
            'data' => $coupons->availableForVendor((int) $data['vendor_id']),
        ]);
    }

    public function validate(CouponValidateRequest $request, PricingService $pricing): JsonResponse
    {
        $data = $request->validated();
        $code = trim($data['code']);
        if ($code === '') {
            throw ValidationException::withMessages(['code' => ['invalid_coupon']]);
        }
        $quote = $pricing->quote($request->user(), $code, null, $data['address_book_id'] ?? null);
        $discountCents = Money::cents($quote['discount']);

        return response()->json([
            'code' => $code,
            'discount_cents' => $discountCents,
        ]);
    }
}
