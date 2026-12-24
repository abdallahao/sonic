<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CategoryIndexRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Vendor;
use App\Support\ApiPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\Paginator;

class CategoryController extends Controller
{
    public function index(CategoryIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $query = Category::query()->where(function ($q) use ($data) {
            $q->whereNull('vendor_id');
            if (isset($data['vendor_id'])) {
                $q->orWhereIn('vendor_id', Vendor::active()->whereKey($data['vendor_id'])->select('id'));
            }
        })
            ->whereIn('status_id', fn ($status) => $status
                ->select('id')
                ->from('pm_categories_status')
                ->where('code', 'active'))
            ->whereIn('vendor_type', fn ($type) => $type
                ->select('id')
                ->from('vn_types_of_vendors')
                ->where('is_active', true));

        if (isset($data['vendor_type'])) {
            $query->where('vendor_type', (int) $data['vendor_type']);
        }

        $tree = collect($this->tree($query));
        $size = ApiPage::size($request);
        $page = Paginator::resolveCurrentPage();

        return response()->json(['data' => $tree->forPage($page, $size)->values(), 'total' => $tree->count(), 'current_page' => $page, 'per_page' => $size, 'last_page' => max(1, (int) ceil($tree->count() / $size))]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function tree(Builder $query): array
    {
        $nodes = $query->with('media')->orderBy('id')->get()->keyBy('id');
        $children = [];

        foreach ($nodes as $node) {
            $parentId = $node->parent_id;

            // Keep only links to visible parents; hidden parents drop their whole branch.
            if ($parentId !== null && $parentId !== $node->id && $nodes->has($parentId)) {
                $children[$parentId][] = $node->id;
            }
        }

        $visited = [];

        $build = function (int $id) use (&$build, &$visited, $children, $nodes): array {
            // Visited guard stops recursion if corrupt data forms a cycle.
            $visited[$id] = true;
            $node = $nodes[$id];
            $nested = [];

            foreach ($children[$id] ?? [] as $childId) {
                if (! isset($visited[$childId])) {
                    $nested[] = $build($childId);
                }
            }

            return (new CategoryResource($node))->resolve() + [
                'children' => $nested,
            ];
        };

        $tree = [];

        foreach ($nodes as $node) {
            if ($node->parent_id === null && ! isset($visited[$node->id])) {
                $tree[] = $build($node->id);
            }
        }

        return $tree;
    }
}
