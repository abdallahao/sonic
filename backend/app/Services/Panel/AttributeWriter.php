<?php

namespace App\Services\Panel;

use App\Http\Requests\Panel\AttributeInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AttributeWriter
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly AttributeQueries $queries,
        private readonly AttributeInput $input,
    ) {}

    public function store(Request $request): void
    {
        $this->panel->authorizeAdmin($request);

        $data = $this->input->validateType($request, null);

        DB::transaction(function () use ($data): void {
            $now = now();
            $typeId = DB::table('pm_product_attribute_types')->insertGetId([
                'name' => $data['name'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->syncCategories($typeId, $data['categories'], $now);
        });
    }

    public function update(Request $request, int $attribute): void
    {
        $this->panel->authorizeAdmin($request);

        $type = $this->queries->findType($attribute);
        $data = $this->input->validateType($request, (int) $type->id);

        DB::transaction(function () use ($type, $data): void {
            $now = now();
            DB::table('pm_product_attribute_types')
                ->where('id', $type->id)
                ->update(['name' => $data['name'], 'updated_at' => $now]);
            $this->syncCategories((int) $type->id, $data['categories'], $now);
        });
    }

    public function destroy(Request $request, int $attribute): bool
    {
        $this->panel->authorizeAdmin($request);

        $type = $this->queries->findType($attribute);

        // Variation assignments reference types and values; block instead of orphaning them.
        if ($this->typeInUse((int) $type->id)) {
            return false;
        }

        DB::transaction(function () use ($type): void {
            DB::table('pm_product_category_attribute_types')
                ->where('attribute_type_id', $type->id)
                ->delete();
            DB::table('pm_product_attribute_type_values')
                ->where('attribute_type_id', $type->id)
                ->delete();
            DB::table('pm_product_attribute_types')
                ->where('id', $type->id)
                ->delete();
        });

        return true;
    }

    public function storeValue(Request $request, int $attribute): void
    {
        $this->panel->authorizeAdmin($request);

        $type = $this->queries->findType($attribute);
        $name = $this->input->validateValue($request, (int) $type->id, null);

        $now = now();
        DB::table('pm_product_attribute_type_values')->insert([
            'attribute_type_id' => $type->id,
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function updateValue(Request $request, int $attribute, int $value): void
    {
        $this->panel->authorizeAdmin($request);

        $type = $this->queries->findType($attribute);
        $existing = $this->queries->findValue((int) $type->id, $value);
        $name = $this->input->validateValue($request, (int) $type->id, (int) $existing->id);

        DB::table('pm_product_attribute_type_values')
            ->where('id', $existing->id)
            ->update(['name' => $name, 'updated_at' => now()]);
    }

    public function destroyValue(Request $request, int $attribute, int $value): bool
    {
        $this->panel->authorizeAdmin($request);

        $type = $this->queries->findType($attribute);
        $existing = $this->queries->findValue((int) $type->id, $value);

        // Variation attributes restrict-delete values; refuse cleanly before hitting the FK.
        if (DB::table('pm_product_variation_attributes')->where('value_id', $existing->id)->exists()) {
            return false;
        }

        DB::table('pm_product_attribute_type_values')->where('id', $existing->id)->delete();

        return true;
    }

    private function syncCategories(int $typeId, array $categoryIds, mixed $now): void
    {
        // Pivot rows cascade on type delete, but sync explicitly so no stale links remain.
        DB::table('pm_product_category_attribute_types')
            ->where('attribute_type_id', $typeId)
            ->delete();

        if ($categoryIds === []) {
            return;
        }

        DB::table('pm_product_category_attribute_types')->insert(array_map(
            fn (int $categoryId): array => [
                'category_id' => $categoryId,
                'attribute_type_id' => $typeId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $categoryIds
        ));
    }

    private function typeInUse(int $typeId): bool
    {
        $valueIds = DB::table('pm_product_attribute_type_values')
            ->where('attribute_type_id', $typeId)
            ->pluck('id');

        return DB::table('pm_product_variation_attributes')
            ->where(function ($query) use ($typeId, $valueIds): void {
                $query->where('type_id', $typeId);
                if ($valueIds->isNotEmpty()) {
                    $query->orWhereIn('value_id', $valueIds);
                }
            })
            ->exists();
    }
}
