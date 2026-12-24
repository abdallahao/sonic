<?php

namespace App\Services\Panel;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CategoryManagement
{
    public function destroy(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            // Detach children before soft-deleting so they never point at a hidden parent.
            Category::query()->where('parent_id', $category->id)->update(['parent_id' => null]);
            $category->delete();
        });
    }

    public function types(): Collection
    {
        return DB::table('vn_types_of_vendors')->orderBy('name')->get();
    }

    public function statuses(): Collection
    {
        return DB::table('pm_categories_status')->orderBy('id')->get();
    }

    public function descendantIds(int $categoryId): array
    {
        $children = DB::table('pm_categories')
            ->get(['id', 'parent_id'])
            ->groupBy(fn (object $category): int => (int) ($category->parent_id ?? 0));

        $result = [];
        $stack = [$categoryId];

        while ($stack !== []) {
            $id = (int) array_pop($stack);

            foreach ($children->get($id, []) as $child) {
                $childId = (int) $child->id;

                // Guard against corrupt pre-existing cycles so traversal always terminates.
                if ($childId === $categoryId || in_array($childId, $result, true)) {
                    continue;
                }

                $result[] = $childId;
                $stack[] = $childId;
            }
        }

        return $result;
    }
}
