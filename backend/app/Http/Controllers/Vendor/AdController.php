<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\Panel\AdQueries;
use App\Services\Panel\AdWriter;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly AdQueries $queries,
        private readonly AdWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('vendor.ads.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('vendor.ads.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.ads.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء الإعلان بنجاح.'
            : 'Ad created successfully.');
    }

    public function edit(Request $request, int $ad): View
    {
        return view('vendor.ads.form', $this->queries->edit($request, $ad));
    }

    public function update(Request $request, int $ad): RedirectResponse
    {
        $this->writer->update($request, $ad);

        return redirect()->route('dash.ads.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث الإعلان بنجاح.'
            : 'Ad updated successfully.');
    }

    public function destroy(Request $request, int $ad): RedirectResponse
    {
        $this->writer->destroy($request, $ad);

        return redirect()->route('dash.ads.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف الإعلان بنجاح.'
            : 'Ad deleted successfully.');
    }
}
