<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Panel\CategoryManagement;
use App\Services\Panel\PanelTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryManagement $management) {}

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('admin.categories.index', [
            'categories' => PanelTable::page(Category::query()->whereNull('vendor_id')
                ->with('parent')
                ->orderBy('id'), ['name', 'description'], ['status' => 'status_id', 'type' => 'vendor_type']),
            'types' => $this->management->types(),
            'statuses' => $this->management->statuses(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        $types = $this->management->types();
        $statuses = $this->management->statuses();

        return view('admin.categories.form', [
            'category' => new Category,
            'types' => $types,
            'statuses' => $statuses,
            'parentOptions' => Category::query()->whereNull('vendor_id')->orderBy('name')->get(),
            'currentTypeId' => $types->firstWhere('code', 'restaurant')?->id ?? $types->first()?->id,
            'currentStatusId' => $statuses->firstWhere('code', 'active')?->id ?? $statuses->first()?->id,
            'currentParentId' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $data = $this->validateCategory($request, null);

        Category::create($this->attributes($data));

        return redirect()->route('dash.categories.index')->with('status', $this->isArabic()
            ? 'تم إنشاء التصنيف بنجاح.'
            : 'Category created successfully.');
    }

    public function edit(Request $request, Category $category): View
    {
        $this->authorizeAdmin($request);
        abort_if($category->vendor_id !== null, 404);

        $types = $this->management->types();
        $statuses = $this->management->statuses();
        $excluded = array_merge([$category->id], $this->management->descendantIds($category->id));

        return view('admin.categories.form', [
            'category' => $category,
            'types' => $types,
            'statuses' => $statuses,
            // Exclude self and every descendant so deep hierarchies cannot cycle.
            'parentOptions' => Category::query()->whereNull('vendor_id')
                ->whereNotIn('id', $excluded)
                ->orderBy('name')
                ->get(),
            'currentTypeId' => $category->vendor_type,
            'currentStatusId' => $category->status_id,
            'currentParentId' => $category->parent_id,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_if($category->vendor_id !== null, 404);

        $data = $this->validateCategory($request, $category);

        $category->update($this->attributes($data));

        return redirect()->route('dash.categories.index')->with('status', $this->isArabic()
            ? 'تم تحديث التصنيف بنجاح.'
            : 'Category updated successfully.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_if($category->vendor_id !== null, 404);

        $this->management->destroy($category);

        return redirect()->route('dash.categories.index')->with('status', $this->isArabic()
            ? 'تم حذف التصنيف بنجاح.'
            : 'Category deleted successfully.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?Category $category): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('pm_categories', 'id')->whereNull('vendor_id')->whereNull('deleted_at'),
            ],
            'vendor_type' => ['required', 'integer', Rule::exists('vn_types_of_vendors', 'id')],
            'status_id' => ['required', 'integer', Rule::exists('pm_categories_status', 'id')],
        ], $this->validationMessages());

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        // Check self and all descendants, not just direct children.
        if ($category !== null && $parentId !== null
            && ($parentId === $category->id || in_array($parentId, $this->management->descendantIds($category->id), true))) {
            throw ValidationException::withMessages([
                'parent_id' => [$this->isArabic()
                    ? 'لا يمكن أن يكون التصنيف أباً لنفسه أو لتصنيف تابع له.'
                    : 'A category cannot be its own parent or a descendant of itself.'],
            ]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'vendor_type' => $data['vendor_type'],
            'status_id' => $data['status_id'],
        ];
    }

    private function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        if ($this->isArabic()) {
            return [
                'name.required' => 'اسم التصنيف مطلوب.',
                'name.string' => 'اسم التصنيف غير صالح.',
                'name.max' => 'اسم التصنيف طويل جداً.',
                'description.string' => 'الوصف غير صالح.',
                'description.max' => 'الوصف طويل جداً.',
                'parent_id.integer' => 'التصنيف الأب غير صالح.',
                'parent_id.exists' => 'التصنيف الأب المحدد غير موجود.',
                'vendor_type.required' => 'نوع المتجر مطلوب.',
                'vendor_type.integer' => 'نوع المتجر غير صالح.',
                'vendor_type.exists' => 'نوع المتجر المحدد غير صالح.',
                'status_id.required' => 'حالة التصنيف مطلوبة.',
                'status_id.integer' => 'حالة التصنيف غير صالحة.',
                'status_id.exists' => 'حالة التصنيف المحددة غير صالحة.',
            ];
        }

        return [
            'name.required' => 'The category name is required.',
            'name.string' => 'The category name is invalid.',
            'name.max' => 'The category name is too long.',
            'description.string' => 'The description is invalid.',
            'description.max' => 'The description is too long.',
            'parent_id.integer' => 'The parent category is invalid.',
            'parent_id.exists' => 'The selected parent category does not exist.',
            'vendor_type.required' => 'The vendor type is required.',
            'vendor_type.integer' => 'The vendor type is invalid.',
            'vendor_type.exists' => 'The selected vendor type is invalid.',
            'status_id.required' => 'The category status is required.',
            'status_id.integer' => 'The category status is invalid.',
            'status_id.exists' => 'The selected category status is invalid.',
        ];
    }
}
