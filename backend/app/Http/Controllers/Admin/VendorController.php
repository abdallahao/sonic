<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\Panel\PanelContext;
use App\Services\Panel\VendorQueries;
use App\Services\Panel\VendorWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly VendorQueries $queries,
        private readonly VendorWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.vendors.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('admin.vendors.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.vendors.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء المتجر بنجاح.'
            : 'Vendor created successfully.');
    }

    public function edit(Request $request, Vendor $vendor): View
    {
        return view('admin.vendors.form', $this->queries->edit($request, $vendor));
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->writer->update($request, $vendor);

        return redirect()->route('dash.vendors.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث المتجر بنجاح.'
            : 'Vendor updated successfully.');
    }

    public function destroy(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->writer->destroy($request, $vendor);

        return redirect()->route('dash.vendors.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف المتجر بنجاح.'
            : 'Vendor deleted successfully.');
    }
}
