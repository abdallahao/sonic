<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OfferIndexRequest;
use App\Http\Resources\OfferResource;
use App\Models\Vendor;
use App\Services\OfferService;
use Illuminate\Http\JsonResponse;

class OfferController extends Controller
{
    public function index(OfferIndexRequest $request, OfferService $offers): JsonResponse
    {
        $data = $request->validated();

        Vendor::active()->findOrFail($data['vendor_id']);

        return response()->json([
            'data' => OfferResource::collection($offers->availableForVendor((int) $data['vendor_id']))->resolve($request),
        ]);
    }
}
