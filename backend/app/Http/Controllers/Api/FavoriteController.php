<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\FavoriteService;
use App\Support\ApiPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $service) {}

    public function index(Request $request): JsonResponse
    {
        $products = Product::visible()
            ->join('um_favorites', 'um_favorites.product_id', '=', 'pm_products.id')
            ->where('um_favorites.user_id', $request->user()->id)
            ->orderByDesc('um_favorites.id')
            ->select('pm_products.*')
            ->catalog()
            ->paginate(ApiPage::size($request));

        return ApiPage::response($products, $products->map(fn (Product $product): array => $this->present($product))->all());
    }

    public function store(Request $request, int $product): JsonResponse
    {
        // Hidden or soft-deleted products cannot be favorited.
        $record = Product::visible()->whereKey($product)->firstOrFail();

        // insertOrIgnore keeps repeated adds idempotent under the unique user/product index.
        $inserted = $this->service->add($request->user()->id, $product);

        return response()->json([
            'product_id' => (int) $record->id,
            'favorited' => true,
        ], $inserted ? 201 : 200);
    }

    public function destroy(Request $request, int $product): Response
    {
        // Only the token owner's link is removed; repeat deletes are harmless.
        $this->service->remove($request->user()->id, $product);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Product $product): array
    {
        return (new ProductResource($product))->resolve();
    }
}
