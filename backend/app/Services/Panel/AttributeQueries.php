<?php

namespace App\Services\Panel;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AttributeQueries
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        $types = DB::table('pm_product_attribute_types')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $values = DB::table('pm_product_attribute_type_values')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->groupBy('attribute_type_id');

        $assignments = DB::table('pm_product_category_attribute_types')
            ->join('pm_categories', 'pm_categories.id', '=', 'pm_product_category_attribute_types.category_id')
            ->whereNull('pm_categories.deleted_at')
            ->orderBy('pm_categories.name')
            ->get([
                'pm_product_category_attribute_types.attribute_type_id',
                'pm_categories.id',
                'pm_categories.name',
            ])
            ->groupBy('attribute_type_id');

        return [
            'types' => $types,
            'values' => $values,
            'assignments' => $assignments,
        ];
    }

    public function create(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        return [
            'attribute' => (object) ['id' => null, 'name' => ''],
            'categories' => $this->categories(),
            'assignedCategoryIds' => [],
            'values' => collect(),
        ];
    }

    public function edit(Request $request, int $attribute): array
    {
        $this->panel->authorizeAdmin($request);

        $type = $this->findType($attribute);

        return [
            'attribute' => $type,
            'categories' => $this->categories(),
            'assignedCategoryIds' => DB::table('pm_product_category_attribute_types')
                ->where('attribute_type_id', $type->id)
                ->pluck('category_id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            'values' => DB::table('pm_product_attribute_type_values')
                ->where('attribute_type_id', $type->id)
                ->orderBy('name')
                ->orderBy('id')
                ->get(),
        ];
    }

    public function findType(int $id): object
    {
        $type = DB::table('pm_product_attribute_types')->where('id', $id)->first();
        abort_if($type === null, 404);

        return $type;
    }

    public function findValue(int $typeId, int $valueId): object
    {
        $value = DB::table('pm_product_attribute_type_values')
            ->where('id', $valueId)
            ->where('attribute_type_id', $typeId)
            ->first();
        abort_if($value === null, 404);

        return $value;
    }

    private function categories(): Collection
    {
        return DB::table('pm_categories')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
