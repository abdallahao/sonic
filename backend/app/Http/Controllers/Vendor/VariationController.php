<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ProductVariation;
use App\Services\Panel\PanelContext;
use App\Services\Panel\VariationQueries;
use App\Services\Panel\VariationWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VariationController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly VariationQueries $queries,
        private readonly VariationWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('vendor.variations.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('vendor.variations.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_array($request->input('rows'))) {
            $counts = $this->writer->storeBatch($request);
            $created = $counts['created'];
            $updated = $counts['updated'];

            return redirect()->route('dash.variations.index')->with('status', $this->panel->isArabic()
                ? "تم حفظ الخيارات بنجاح (جديد: {$created}، محدّث: {$updated})."
                : "Variations saved successfully (created: {$created}, updated: {$updated}).");
        }

        $this->writer->store($request);

        return redirect()->route('dash.variations.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء الخيار بنجاح.'
            : 'Variation created successfully.');
    }

    public function edit(Request $request, ProductVariation $variation): View
    {
        return view('vendor.variations.form', $this->queries->edit($request, $variation));
    }

    public function update(Request $request, ProductVariation $variation): RedirectResponse
    {
        $this->writer->update($request, $variation);

        return redirect()->route('dash.variations.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث الخيار بنجاح.'
            : 'Variation updated successfully.');
    }

    public function destroy(Request $request, ProductVariation $variation): RedirectResponse
    {
        $this->writer->destroy($request, $variation);

        return redirect()->route('dash.variations.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف الخيار بنجاح.'
            : 'Variation deleted successfully.');
    }
}
