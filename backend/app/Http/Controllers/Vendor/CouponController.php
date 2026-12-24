<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\Panel\CouponQueries;
use App\Services\Panel\CouponWriter;
use App\Services\Panel\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(
        private readonly PanelContext $panel,
        private readonly CouponQueries $queries,
        private readonly CouponWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        return view('vendor.coupons.index', $this->queries->index($request));
    }

    public function create(Request $request): View
    {
        return view('vendor.coupons.form', $this->queries->create($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->writer->store($request);

        return redirect()->route('dash.coupons.index')->with('status', $this->panel->isArabic()
            ? 'تم إنشاء الكوبون بنجاح.'
            : 'Coupon created successfully.');
    }

    public function edit(Request $request, int $coupon): View
    {
        return view('vendor.coupons.form', $this->queries->edit($request, $coupon));
    }

    public function update(Request $request, int $coupon): RedirectResponse
    {
        $this->writer->update($request, $coupon);

        return redirect()->route('dash.coupons.index')->with('status', $this->panel->isArabic()
            ? 'تم تحديث الكوبون بنجاح.'
            : 'Coupon updated successfully.');
    }

    public function destroy(Request $request, int $coupon): RedirectResponse
    {
        $this->writer->destroy($request, $coupon);

        return redirect()->route('dash.coupons.index')->with('status', $this->panel->isArabic()
            ? 'تم حذف الكوبون بنجاح.'
            : 'Coupon deleted successfully.');
    }
}
