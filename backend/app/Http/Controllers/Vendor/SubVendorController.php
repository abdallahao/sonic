<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use App\Services\Panel\SubVendorQueries;
use App\Services\Panel\SubVendorWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubVendorController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly SubVendorQueries $queries,
        private readonly SubVendorWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('vendor.branches.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('vendor.branches.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.branches.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء الفرع بنجاح.'
            : 'Branch created successfully.');
    }

    public function edit(Request $request, Vendor $branch): View
    {
        return view('vendor.branches.form', $this->queries->edit($request, $branch));
    }

    public function update(Request $request, Vendor $branch): RedirectResponse
    {
        $this->writer->update($request, $branch);

        return redirect()->route('dash.branches.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث الفرع بنجاح.'
            : 'Branch updated successfully.');
    }

    public function destroy(Request $request, Vendor $branch): RedirectResponse
    {
        $this->writer->destroy($request, $branch);

        return redirect()->route('dash.branches.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف الفرع بنجاح.'
            : 'Branch deleted successfully.');
    }
}
