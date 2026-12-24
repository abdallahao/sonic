<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Panel\PanelContext;
use App\Services\Panel\ProductImport;
use App\Services\Panel\ProductQueries;
use App\Services\Panel\ProductWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ProductExcel;

    public function __construct(
        private readonly PanelContext $panel,
        private readonly ProductQueries $queries,
        private readonly ProductWriter $writer,
        private readonly ProductImport $import,
    ) {}

    public function index(Request $request): View
    {
        return view('vendor.products.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('vendor.products.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.products.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء المنتج بنجاح.'
            : 'Product created successfully.');
    }

    public function edit(Request $request, Product $product): View
    {
        return view('vendor.products.form', $this->queries->edit($request, $product));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->writer->update($request, $product);

        return redirect()->route('dash.products.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث المنتج بنجاح.'
            : 'Product updated successfully.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->writer->destroy($request, $product);

        return redirect()->route('dash.products.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف المنتج بنجاح.'
            : 'Product deleted successfully.');
    }

    public function duplicate(Request $request, Product $product): RedirectResponse
    {
        $clone = $this->writer->duplicate($request, $product);

        return redirect()->route('dash.products.edit', $clone)->with('status', $this->panel->isArabic()
            ? 'تم نسخ المنتج بنجاح. راجع التفاصيل قبل الحفظ.'
            : 'Product duplicated successfully. Review the details before saving.');
    }

    public function restore(Request $request, string $product): RedirectResponse
    {
        $this->writer->restore($request, $product);

        return redirect()->route('dash.products.index', ['trashed' => 1])->with('status', $this->panel->isArabic()
            ? 'تمت استعادة المنتج بنجاح.'
            : 'Product restored successfully.');
    }
}
