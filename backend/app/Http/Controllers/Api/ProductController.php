<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProductIndexRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $perPage = (int) ($data['per_page'] ?? 15);
        $query = Product::visible()->catalog();

        if (($name = trim((string) ($data['name'] ?? ''))) !== '') {
            $query->where('name', 'like', '%'.$name.'%');
        }

        if (isset($data['category_id'])) {
            $query->where('category_id', (int) $data['category_id']);
        }

        if (isset($data['vendor_id'])) {
            $query->where('vendor_id', (int) $data['vendor_id']);
        }

        if (isset($data['min_price']) || isset($data['max_price']) || $request->boolean('in_stock')) {
            $query->whereHas('variations', function ($q) use ($data, $request) {
                if (isset($data['min_price'])) {
                    $q->where('price', '>=', $data['min_price']);
                }
                if (isset($data['max_price'])) {
                    $q->where('price', '<=', $data['max_price']);
                }
                if ($request->boolean('in_stock')) {
                    $q->where('quantity', '>', 0);
                }
            });
        }
        $sort = $data['sort'] ?? null;
        if ($sort === 'newest') {
            $query->latest('id');
        }
        if ($sort === 'name') {
            $query->orderBy('name');
        }
        if (in_array($sort, ['price_asc', 'price_desc'], true)) {
            $query->withMin('variations', 'price')->orderBy('variations_min_price', $sort === 'price_asc' ? 'asc' : 'desc');
        }
        $paginator = $query->orderBy('id')->paginate($perPage)->withQueryString();
        $paginator->through(fn (Product $product): array => $this->present($product));

        return response()->json($paginator);
    }

    public function show(Product $product): JsonResponse
    {
        $product = Product::visible()
            ->catalog()
            ->whereKey($product->getKey())
            ->firstOrFail();

        return response()->json($this->present($product));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Product $product): array
    {
        return (new ProductResource($product))->resolve();
    }
}
