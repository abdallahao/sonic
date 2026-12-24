<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\AttributeQueries;
use App\Services\Panel\AttributeWriter;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly AttributeQueries $queries,
        private readonly AttributeWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.attributes.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('admin.attributes.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.attributes.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء خاصية المنتج بنجاح.'
            : 'Product attribute created successfully.');
    }

    public function edit(Request $request, int $attribute): View
    {
        return view('admin.attributes.form', $this->queries->edit($request, $attribute));
    }

    public function update(Request $request, int $attribute): RedirectResponse
    {
        $this->writer->update($request, $attribute);

        return redirect()->route('dash.attributes.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث خاصية المنتج بنجاح.'
            : 'Product attribute updated successfully.');
    }

    public function destroy(Request $request, int $attribute): RedirectResponse
    {
        if (! $this->writer->destroy($request, $attribute)) {
            return redirect()->route('dash.attributes.index')->withErrors([
                'attribute' => $this->panel->isArabic()
                    ? 'لا يمكن حذف خاصية مستخدمة في خيارات المنتجات.'
                    : 'Cannot delete an attribute used by product variations.',
            ]);
        }

        return redirect()->route('dash.attributes.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف خاصية المنتج بنجاح.'
            : 'Product attribute deleted successfully.');
    }

    public function storeValue(Request $request, int $attribute): RedirectResponse
    {
        $this->writer->storeValue($request, $attribute);

        return redirect()->route('dash.attributes.edit', ['attribute' => $attribute])->with('status', $this->panel->isArabic()
            ? 'تمت إضافة قيمة الخاصية بنجاح.'
            : 'Attribute value added successfully.');
    }

    public function updateValue(Request $request, int $attribute, int $value): RedirectResponse
    {
        $this->writer->updateValue($request, $attribute, $value);

        return redirect()->route('dash.attributes.edit', ['attribute' => $attribute])->with('status', $this->panel->isArabic()
            ? 'تم تحديث قيمة الخاصية بنجاح.'
            : 'Attribute value updated successfully.');
    }

    public function destroyValue(Request $request, int $attribute, int $value): RedirectResponse
    {
        if (! $this->writer->destroyValue($request, $attribute, $value)) {
            return redirect()->route('dash.attributes.edit', ['attribute' => $attribute])->withErrors([
                'value' => $this->panel->isArabic()
                    ? 'لا يمكن حذف قيمة مستخدمة في خيارات المنتجات.'
                    : 'Cannot delete a value used by product variations.',
            ]);
        }

        return redirect()->route('dash.attributes.edit', ['attribute' => $attribute])->with('status', $this->panel->isArabic()
            ? 'تم حذف قيمة الخاصية بنجاح.'
            : 'Attribute value deleted successfully.');
    }
}
