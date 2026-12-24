<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\OrderStatusService;
use App\Services\Panel\VendorOrders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly VendorOrders $management) {}

    public function index(Request $request): View
    {
        return view('vendor.fulfillment.index', $this->management->index($request));
    }

    public function show(Request $request, string $order): View
    {
        return view('vendor.fulfillment.show', $this->management->show($request, $order));
    }

    public function updateStatus(Request $request, string $order, OrderStatusService $statuses): RedirectResponse
    {
        $user = $this->management->panelUser($request);
        $this->management->authorizePanel($user);

        abort_unless(ctype_digit($order), 404);

        $record = $this->management->scopedOrder($user, (int) $order);
        abort_if($record === null, 404);

        $validated = $request->validate([
            'status' => ['required_without:code', 'nullable', 'string', 'max:255'],
            'code' => ['required_without:status', 'nullable', 'string', 'max:255'],
        ]);

        $code = trim((string) ($validated['status'] ?? $validated['code'] ?? ''));

        // All workflow side effects stay inside OrderStatusService.
        $statuses->transition($record, $user, $code);

        $message = app()->getLocale() === 'en'
            ? 'Order status updated successfully.'
            : 'تم تحديث حالة الطلب بنجاح.';

        return redirect()
            ->route('dash.fulfillment.show', ['order' => $record->id])
            ->with('status', $message);
    }
}
