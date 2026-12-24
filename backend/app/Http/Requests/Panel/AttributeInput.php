<?php

namespace App\Http\Requests\Panel;

use App\Services\Panel\PanelContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AttributeInput
{
    public function __construct(
        private readonly PanelContext $panel,
    ) {}

    public function validateType(Request $request, ?int $ignoreId): array
    {
        $unique = Rule::unique('pm_product_attribute_types', 'name');
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $unique],
            'categories' => ['nullable', 'array'],
            'categories.*' => [
                'integer',
                'distinct',
                Rule::exists('pm_categories', 'id')->whereNull('deleted_at'),
            ],
        ], $this->validationMessages());

        return [
            'name' => $data['name'],
            'categories' => array_values(array_unique(array_map('intval', $data['categories'] ?? []))),
        ];
    }

    public function validateValue(Request $request, int $typeId, ?int $ignoreId): string
    {
        $unique = Rule::unique('pm_product_attribute_type_values', 'name')
            ->where(fn ($query) => $query->where('attribute_type_id', $typeId));
        if ($ignoreId !== null) {
            $unique->ignore($ignoreId);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', $unique],
        ], $this->validationMessages());

        return $data['name'];
    }

    private function validationMessages(): array
    {
        if ($this->panel->isArabic()) {
            return [
                'name.required' => 'الاسم مطلوب.',
                'name.string' => 'الاسم غير صالح.',
                'name.max' => 'الاسم طويل جداً.',
                'name.unique' => 'هذا الاسم مستخدم بالفعل.',
                'categories.array' => 'التصنيفات غير صالحة.',
                'categories.*.integer' => 'التصنيف المحدد غير صالح.',
                'categories.*.distinct' => 'لا يمكن تكرار التصنيف نفسه.',
                'categories.*.exists' => 'أحد التصنيفات المحددة غير موجود.',
            ];
        }

        return [
            'name.required' => 'The name is required.',
            'name.string' => 'The name is invalid.',
            'name.max' => 'The name is too long.',
            'name.unique' => 'This name is already in use.',
            'categories.array' => 'The categories are invalid.',
            'categories.*.integer' => 'The selected category is invalid.',
            'categories.*.distinct' => 'The same category cannot be selected twice.',
            'categories.*.exists' => 'A selected category does not exist.',
        ];
    }
}
