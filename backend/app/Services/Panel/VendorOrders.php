<?php

namespace App\Services\Panel;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class VendorOrders
{
    public function index(Request $request): array
    {
        $user = $this->panelUser($request);
        $this->authorizePanel($user);
        $isAdmin = $this->isAdmin($user);

        $query = $this->orderQuery()
            ->orderByDesc('o.id');

        // Vendors only see orders belonging to their own vendor row.
        if (! $isAdmin) {
            $query->where('v.user_id', $user->getAuthIdentifier());
        }

        $orders = $query->get();

        // Batch-load product names once so each order summary avoids N+1 queries.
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

        // Mirrors OrderStatusService::VENDOR_FLOW for rendering the single next action.
        $transitions = [
            'paid' => 'confirmed',
            'confirmed' => 'preparing',
            'preparing' => 'ready',
        ];
        $nextStatus = $transitions[$record->status_code] ?? null;

        return [
            'order' => $record,
            'items' => $items,
            'timeline' => $timeline,
            'isAdmin' => $isAdmin,
            'nextStatus' => $nextStatus,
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

    public function scopedOrder(User $user, int $orderId): ?Order
    {
        $query = Order::query()->whereKey($orderId);

        // Foreign vendor orders resolve as missing so they stay hidden as 404.
        if (! $this->isAdmin($user)) {
            $query->whereIn(
                'seller_id',
                DB::table('vn_vendors')
                    ->select('id')
                    ->where('user_id', $user->getAuthIdentifier())
            );
        }

        return $query->first();
    }

    public function panelUser(Request $request): User
    {
        $user = $request->user('web');
        abort_if($user === null, 403);

        return $user;
    }

    public function authorizePanel(User $user): void
    {
        abort_unless($this->isAdmin($user) || $this->isVendor($user), 403);
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasRole('Admin', 'web');
    }

    private function isVendor(User $user): bool
    {
        return $user->hasRole('Vendor', 'web');
    }
}
