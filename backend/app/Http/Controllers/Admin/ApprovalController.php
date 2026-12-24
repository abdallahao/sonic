<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\ApprovalManagement;
use App\Services\Panel\PanelTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private readonly ApprovalManagement $management) {}

    // Only these approval tables are reachable; route segments never reach SQL directly.

    private const ALIASES = [
        'product' => 'products',
        'pm_products' => 'products',
        'coupon' => 'coupons',
        'vn_coupons' => 'coupons',
        'offer' => 'offers',
        'vn_offers' => 'offers',
        'ad' => 'ads',
        'core_ads' => 'ads',
    ];

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $pendingId = $this->management->statusId('pending');

        return view('admin.approvals.index', [
            'approvals' => $this->pendingItems((int) $pendingId),
        ]);
    }

    public function edit(Request $request, string $type, string $approval): View
    {
        $this->authorizeAdmin($request);
        $type = $this->resolveType($type);
        $row = $this->findRow($type, $approval);
        $item = $this->normalize($type, $row);

        return view('admin.approvals.form', [
            'type' => $type,
            'approval' => $item,
            'currentStatus' => $this->management->statusCode($row->admin_status),
            'recordHash' => $this->management->recordHash($type, $row),
        ]);
    }

    public function update(Request $request, string $type, string $approval): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $type = $this->resolveType($type);
        $row = $this->findRow($type, $approval);

        $isArabic = $this->isArabic();

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'approved', 'rejected'])],
        ], [
            'decision.required' => $isArabic ? 'القرار مطلوب.' : 'The decision is required.',
            'decision.in' => $isArabic ? 'القرار غير صالح.' : 'The decision is invalid.',
        ]);

        $decision = in_array($data['decision'], ['approve', 'approved'], true) ? 'approved' : 'rejected';
        $statusId = $this->management->statusId($decision);

        abort_if($statusId === null, 404);

        $this->management->update($type, $row, $statusId, (string) $request->input('record_hash', ''));

        return redirect()->route('dash.approvals.index')->with('status', $this->decisionMessage($decision));
    }

    public function bulk(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $isArabic = $this->isArabic();

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'approved', 'rejected'])],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*' => ['required', 'string', 'distinct', 'regex:/^(products|coupons|offers|ads):[1-9][0-9]{0,17}$/D'],
        ], [
            'decision.required' => $isArabic ? 'القرار مطلوب.' : 'The decision is required.',
            'decision.in' => $isArabic ? 'القرار غير صالح.' : 'The decision is invalid.',
            'items.required' => $isArabic ? 'اختر عنصراً واحداً على الأقل.' : 'Select at least one item.',
            'items.min' => $isArabic ? 'اختر عنصراً واحداً على الأقل.' : 'Select at least one item.',
            'items.*.regex' => $isArabic ? 'أحد العناصر المحددة غير صالح.' : 'One of the selected items is invalid.',
        ]);

        $decision = in_array($data['decision'], ['approve', 'approved'], true) ? 'approved' : 'rejected';
        $statusId = $this->management->statusId($decision);
        abort_if($statusId === null, 404);

        $parsed = [];
        foreach ($data['items'] as $token) {
            [$type, $id] = explode(':', $token, 2);
            $parsed[] = ['type' => $type, 'id' => (int) $id];
        }

        $count = $this->management->bulkUpdate($parsed, $statusId);

        $message = $isArabic
            ? ($decision === 'approved'
                ? "تمت الموافقة على {$count} سجل بنجاح."
                : "تم رفض {$count} سجل بنجاح.")
            : ($decision === 'approved'
                ? "Approved {$count} record(s) successfully."
                : "Rejected {$count} record(s) successfully.");

        return redirect()->route('dash.approvals.index')->with('status', $message);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user('web')?->hasRole('Admin', 'web') === true, 403);
    }

    private function resolveType(string $type): string
    {
        $type = self::ALIASES[$type] ?? $type;

        abort_unless(isset(ApprovalManagement::TYPES[$type]), 404);

        return $type;
    }

    private function findRow(string $type, string $id): object
    {
        $row = null;

        if (ctype_digit($id)) {
            $query = $this->management->detailQuery($type)->where('x.id', (int) $id);

            if ($type !== 'ads') {
                $query->whereNull('x.deleted_at');
            }

            $row = $query->first();
        }

        abort_if($row === null, 404);

        return $row;
    }

    /**
     * @return array<int, object>
     */
    private function pendingItems(int $pendingId)
    {
        $union = null;
        foreach (['products', 'coupons', 'offers', 'ads'] as $type) {
            $code = match ($type) {
                'products' => 'x.product_code','ads' => 'NULL',default => 'x.code'
            };
            $dates = $type === 'products' ? 'NULL as starting_date,NULL as ended_date' : 'x.starting_date,x.ended_date';
            $query = $this->management->detailQuery($type)->where('x.admin_status', $pendingId)
                ->select(['x.id', 'x.name', 'x.created_at', 'v.company_name as vendor_name'])
                ->selectRaw("'$type' as type,$code as code,$dates");
            if ($type !== 'ads') {
                $query->whereNull('x.deleted_at');
            }
            $union = $union ? $union->unionAll($query) : $query;
        }
        $q = DB::query()->fromSub($union, 'pending')->orderBy('type')->orderBy('id');

        return PanelTable::page($q, ['name', 'vendor_name', 'code'], ['kind' => 'type']);
    }

    private function normalize(string $type, object $row): object
    {
        $isProduct = $type === 'products';

        return (object) [
            'type' => $type,
            'id' => (int) $row->id,
            'code' => $type === 'ads' ? null : ($row->code ?? null),
            'name' => $row->name,
            'description' => $row->description ?? null,
            'vendor_name' => $row->vendor_name ?? null,
            'category_name' => $row->category_name ?? null,
            'currency_code' => $row->currency_code ?? null,
            'status_name' => $row->status_name ?? null,
            'status_active' => property_exists($row, 'status_active') ? (bool) $row->status_active : null,
            'amount' => $isProduct ? null : ($row->amount ?? null),
            'value' => $isProduct ? null : ($row->value ?? null),
            'minimum_total' => $isProduct ? null : ($row->minimum_total ?? null),
            'starting_date' => $row->starting_date ?? null,
            'ended_date' => $row->ended_date ?? null,
            'admin_status' => $row->admin_status,
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
        ];
    }

    private function decisionMessage(string $decision): string
    {
        $isArabic = $this->isArabic();

        if ($isArabic) {
            return $decision === 'approved'
                ? 'تمت الموافقة على السجل بنجاح.'
                : 'تم رفض السجل بنجاح.';
        }

        return $decision === 'approved'
            ? 'Record approved successfully.'
            : 'Record rejected successfully.';
    }

    private function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }
}
