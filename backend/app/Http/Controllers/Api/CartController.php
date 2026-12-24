<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CartMergeRequest;
use App\Http\Requests\Api\CartStoreRequest;
use App\Http\Requests\Api\CartUpdateRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function clear(Request $request, CartService $cart): JsonResponse
    {
        return response()->json((new CartResource($cart->clear($request->user()->id)))->resolve($request));
    }

    public function merge(CartMergeRequest $request, CartService $cart): JsonResponse
    {
        $data = $request->validated();

        return response()->json((new CartResource($cart->merge($request->user()->id, $data['items'])))->resolve($request));
    }

    public function show(Request $request, CartService $cart): JsonResponse
    {
        return response()->json((new CartResource($cart->getCart((int) $request->user()->id)))->resolve($request));
    }

    public function store(CartStoreRequest $request, CartService $cart): JsonResponse
    {
        $data = $request->validated();

        // Buyer identity always comes from the authenticated token, never the payload.
        $result = $cart->addItem(
            (int) $request->user()->id,
            (int) $data['variation_id'],
            (int) $data['quantity'],
        );

        return response()->json((new CartResource($result))->resolve($request), 201);
    }

    public function update(CartUpdateRequest $request, CartService $cart, int $item): JsonResponse
    {
        $data = $request->validated();

        // Buyer identity always comes from the authenticated token, never the payload.
        $result = $cart->updateItem(
            (int) $request->user()->id,
            $item,
            (int) $data['quantity'],
        );

        return response()->json((new CartResource($result))->resolve($request));
    }

    public function destroy(Request $request, CartService $cart, int $item): JsonResponse
    {
        $result = $cart->removeItem((int) $request->user()->id, $item);

        return response()->json((new CartResource($result))->resolve($request));
    }
}
