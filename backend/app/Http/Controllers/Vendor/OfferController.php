<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\Panel\OfferQueries;
use App\Services\Panel\OfferWriter;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly OfferQueries $queries,
        private readonly OfferWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('vendor.offers.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('vendor.offers.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.offers.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء العرض بنجاح.'
            : 'Offer created successfully.');
    }

    public function edit(Request $request, int $offer): View
    {
        return view('vendor.offers.form', $this->queries->edit($request, $offer));
    }

    public function update(Request $request, int $offer): RedirectResponse
    {
        $this->writer->update($request, $offer);

        return redirect()->route('dash.offers.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث العرض بنجاح.'
            : 'Offer updated successfully.');
    }

    public function destroy(Request $request, int $offer): RedirectResponse
    {
        $this->writer->destroy($request, $offer);

        return redirect()->route('dash.offers.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف العرض بنجاح.'
            : 'Offer deleted successfully.');
    }
}
