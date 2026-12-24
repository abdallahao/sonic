<?php

namespace App\Services\Panel;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdminOrders
{
    public function index(Request $request): array
    {
        $user = $this->panelUser($request);
        $this->authorizePanel($user);
        $isAdmin = $this->isAdmin($user);

        $query = $this->orderQuery()
            ->orderByDesc('o.id');

        // Vendors are scoped to orders whose seller row is their own vendor.
        if (! $isAdmin) {
            $query->where('v.user_id', $user->getAuthIdentifier());
        }

        PanelTable::apply($query, ['o.id', 'b.full_name', 'b.mobile_no', 'v.company_name', 's.name', 'du.full_name', 'o.total', 'o.after_discount'], ['status' => 'o.last_status'], 'o.created_at', function ($group, $like) {
            $group->orWhereExists(fn ($q) => $q->selectRaw('1')->from('pm_order_details as od')->join('pm_products as p', 'p.id', '=', 'od.product_id')->whereColumn('od.order_id', 'o.id')->whereRaw("p.name LIKE ? ESCAPE '!'", [$like]));
        });
        $orders = $query->paginate($request->integer('per_page') ?: 25)->withQueryString();

        // Batch-load item product names once to build each order's summary without N+1 queries.
        if ($orders->isNotEmpty()) {
            $namesByOrder = DB::table('pm_order_details as od')
                ->join('pm_products as p', 'p.id', '=', 'od.product_id')
                ->whereIn('od.order_id', $orders->pluck('id')->all())
                ->orderBy('od.id')
                ->get(['od.order_id', 'p.name']);

            $summaryByOrder = [];
            foreach ($namesByOrder as $row) {
                $summaryByOrder[$row->order_id][] = (string) $row->name;
            }

            foreach ($orders as $order) {
                $names = array_values(array_unique($summaryByOrder[$order->id] ?? []));
                $order->items_summary = implode(', ', $names);

            }
        }

        return [
            'orders' => $orders,
            'isAdmin' => $isAdmin,
        ];
    }

    public function show(Request $request, string $order): array
    {
        $user = $this->panelUser($request);
        $this->authorizePanel($user);
        $isAdmin = $this->isAdmin($user);

        abort_unless(ctype_digit($order), 404);

        $query = DB::table('pm_orders as o')
            ->join('um_users as b', 'b.id', '=', 'o.buyer_id')
            ->join('vn_vendors as v', 'v.id', '=', 'o.seller_id')
            ->join('pm_order_status as s', 's.id', '=', 'o.last_status')
            ->leftJoin('dr_drivers as d', 'd.id', '=', 'o.driver_id')
            ->leftJoin('um_users as du', 'du.id', '=', 'd.user_id')
            ->leftJoin('um_address_books as a', 'a.id', '=', 'o.address_book_id')
            ->where('o.id', (int) $order)
            ->select([
                'o.*',
                'b.full_name as buyer_name',
                'b.mobile_no as buyer_mobile',
                'v.company_name as seller_name',
                's.code as status_code',
                's.name as status_name',
                'du.full_name as driver_name',
                'a.name as address_name',
                'a.details as address_details',
                'a.mobile_no as address_mobile',
            ]);

        // Foreign vendor orders are hidden as 404, matching panel convention.
        if (! $isAdmin) {
            $query->where('v.user_id', $user->getAuthIdentifier());
        }

        $record = $query->first();
        abort_if($record === null, 404);

        $items = DB::table('pm_order_details as od')
            ->join('pm_products as p', 'p.id', '=', 'od.product_id')
            ->leftJoin('pm_product_variations as pv', 'pv.id', '=', 'od.variation_id')
            ->where('od.order_id', (int) $order)
            ->orderBy('od.id')
            ->select(['od.*', 'p.name as product_name'])
            ->get();

        $timeline = DB::table('pm_order_state as st')
            ->join('pm_order_status as s', 's.id', '=', 'st.status_id')
            ->leftJoin('um_users as u', 'u.id', '=', 'st.created_by')
            ->where('st.order_id', (int) $order)
            ->orderBy('st.id')
            ->select([
                'st.*',
                's.code as status_code',
                's.name as status_name',
                'u.full_name as actor_name',
            ])
            ->get();

        return [
            'order' => $record,
            'items' => $items,
            'timeline' => $timeline,
            'isAdmin' => $isAdmin,
        ];
    }

    private function orderQuery()
    {
        return DB::table('pm_orders as o')
            ->join('um_users as b', 'b.id', '=', 'o.buyer_id')
            ->join('vn_vendors as v', 'v.id', '=', 'o.seller_id')
            ->join('pm_order_status as s', 's.id', '=', 'o.last_status')
            ->leftJoin('dr_drivers as d', 'd.id', '=', 'o.driver_id')
            ->leftJoin('um_users as du', 'du.id', '=', 'd.user_id')
            ->select([
                'o.*',
                'b.full_name as buyer_name',
                'b.mobile_no as buyer_mobile',
                'v.company_name as seller_name',
                's.code as status_code',
                's.name as status_name',
                'du.full_name as driver_name',
            ]);
    }

    private function panelUser(Request $request): User
    {
        $user = $request->user('web');
        abort_if($user === null, 403);

        return $user;
    }

    private function authorizePanel(User $user): void
    {
        abort_unless($this->isAdmin($user) || $user->hasRole('Vendor', 'web'), 403);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('Admin', 'web');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $this->panelUser($request);
        $this->authorizePanel($user);
        $isAdmin = $this->isAdmin($user);
        $isAr = app()->getLocale() === 'ar';

        $query = $this->orderQuery();
        if (! $isAdmin) {
            $query->where('v.user_id', $user->getAuthIdentifier());
        }

        PanelTable::apply($query, ['o.id', 'b.full_name', 'b.mobile_no', 'v.company_name', 's.name', 'du.full_name', 'o.total', 'o.after_discount'], ['status' => 'o.last_status'], 'o.created_at', function ($group, $like) {
            $group->orWhereExists(fn ($q) => $q->selectRaw('1')->from('pm_order_details as od')->join('pm_products as p', 'p.id', '=', 'od.product_id')->whereColumn('od.order_id', 'o.id')->whereRaw("p.name LIKE ? ESCAPE '!'", [$like]));
        });

        $sanitize = static function (mixed $value): string {
            $str = (string) ($value ?? '');
            if (preg_match('/^(?:[\t\r\n]|[\p{Z}\p{C}\s]*[=+@-])/u', $str)) {
                return "'".$str;
            }

            return $str;
        };

        $filename = 'sonic-orders-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $isAr, $sanitize): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $isAr
                ? ['رقم الطلب', 'العميل', 'المتجر', 'المنتجات', 'الحالة', 'الإجمالي قبل الخصم', 'الإجمالي بعد الخصم', 'التاريخ']
                : ['Order ID', 'Buyer', 'Vendor', 'Items', 'Status', 'Total Before Discount', 'Total After Discount', 'Date'], ',', '"', '');

            $query->chunkById(200, function ($chunk) use ($out, $sanitize): void {
                $ids = $chunk->pluck('id')->all();
                $summaryByOrder = [];
                if ($ids !== []) {
                    $names = DB::table('pm_order_details as od')
                        ->join('pm_products as p', 'p.id', '=', 'od.product_id')
                        ->whereIn('od.order_id', $ids)
                        ->orderBy('od.id')
                        ->get(['od.order_id', 'p.name']);
                    foreach ($names as $row) {
                        $summaryByOrder[$row->order_id][] = (string) $row->name;
                    }
                }

                foreach ($chunk as $order) {
                    $itemsSummary = implode(', ', array_values(array_unique($summaryByOrder[$order->id] ?? [])));
                    fputcsv($out, [
                        $sanitize($order->order_number ?? $order->id),
                        $sanitize($order->buyer_name ?? ''),
                        $sanitize($order->seller_name ?? ''),
                        $sanitize($itemsSummary),
                        $sanitize($order->status_name ?? $order->status_code ?? ''),
                        $sanitize($order->total ?? ''),
                        $sanitize($order->after_discount ?? $order->total ?? ''),
                        $sanitize($order->created_at ?? ''),
                    ], ',', '"', '');
                }
            }, 'o.id', 'id');

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
