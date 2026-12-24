<?php

namespace App\Services\Panel;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class HomeManagement
{
    public function index(Request $request): array
    {
        $user = $request->user('web');
        abort_if($user === null, 403);

        $isAdmin = $user->hasRole('Admin', 'web');
        abort_unless($isAdmin || $user->hasRole('Vendor', 'web'), 403);

        $userId = (int) $user->getAuthIdentifier();

        if ($isAdmin) {
            $totals = [
                'orders' => (int) DB::table('pm_orders')->count(),
                'vendors' => (int) DB::table('vn_vendors')->whereNull('deleted_at')->count(),
                'drivers' => (int) DB::table('dr_drivers')->whereNull('deleted_at')->count(),
            ];

            $recentOrders = $this->recentOrdersQuery()
                ->orderByDesc('o.id')
                ->limit(8)
                ->get();

            $driverRows = $this->authorizedActiveDriversQuery()
                ->orderBy('d.id')
                ->get(['d.id', 'u.full_name as name', 'd.location']);
        } else {
            $totals = [
                'orders' => (int) DB::table('pm_orders as o')
                    ->join('vn_vendors as v', 'v.id', '=', 'o.seller_id')
                    ->where('v.user_id', $userId)
                    ->count(),
                'vendors' => (int) DB::table('vn_vendors')
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->count(),
                'drivers' => (int) DB::table('dr_drivers as d')
                    ->join('pm_orders as o', 'o.driver_id', '=', 'd.id')
                    ->join('vn_vendors as v', 'v.id', '=', 'o.seller_id')
                    ->where('v.user_id', $userId)
                    ->whereNull('d.deleted_at')
                    ->distinct()
                    ->count('d.id'),
            ];

            $recentOrders = $this->recentOrdersQuery()
                ->where('v.user_id', $userId)
                ->orderByDesc('o.id')
                ->limit(8)
                ->get();

            $driverRows = $this->authorizedActiveDriversQuery()
                ->whereExists(function (Builder $order) use ($userId): void {
                    $order->selectRaw('1')
                        ->from('pm_orders as o')
                        ->join('vn_vendors as v', 'v.id', '=', 'o.seller_id')
                        ->whereColumn('o.driver_id', 'd.id')
                        ->where('v.user_id', $userId)
                        ->whereNotIn('o.last_status', function (Builder $status): void {
                            $status->select('id')
                                ->from('pm_order_status')
                                ->whereIn('code', ['delivered', 'cancelled']);
                        });
                })
                ->orderBy('d.id')
                ->get(['d.id', 'u.full_name as name', 'd.location']);
        }

        $driverLocations = [];
        foreach ($driverRows as $row) {
            $location = is_string($row->location)
                ? json_decode($row->location, true)
                : $row->location;

            if (! is_array($location)) {
                continue;
            }

            $lat = $location['lat'] ?? null;
            $lng = $location['lng'] ?? null;

            if (! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $lat = (float) $lat;
            $lng = (float) $lng;

            if (! is_finite($lat) || ! is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                continue;
            }

            $driverLocations[] = (object) [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'lat' => $lat,
                'lng' => $lng,
                'map_url' => 'https://www.google.com/maps?q='.$lat.','.$lng,
            ];
        }

        return [
            'user' => $user,
            'role' => $isAdmin ? 'Admin' : 'Vendor',
            'isAdmin' => $isAdmin,
            'totals' => $totals,
            'recentOrders' => $recentOrders,
            'driverLocations' => $driverLocations,
        ];
    }

    private function recentOrdersQuery(): Builder
    {
        return DB::table('pm_orders as o')
            ->join('um_users as b', 'b.id', '=', 'o.buyer_id')
            ->join('vn_vendors as v', 'v.id', '=', 'o.seller_id')
            ->join('pm_order_status as s', 's.id', '=', 'o.last_status')
            ->leftJoin('dr_drivers as d', 'd.id', '=', 'o.driver_id')
            ->leftJoin('um_users as du', 'du.id', '=', 'd.user_id')
            ->select([
                'o.id',
                'b.full_name as buyer_name',
                'v.company_name as seller_name',
                's.code as status_code',
                's.name as status_name',
                'o.total',
                'o.after_discount',
                'du.full_name as driver_name',
                'o.created_at',
            ]);
    }

    private function authorizedActiveDriversQuery(): Builder
    {
        $userMorph = (new User)->getMorphClass();

        return DB::table('dr_drivers as d')
            ->join('um_users as u', 'u.id', '=', 'd.user_id')
            ->join('dr_drivers_status as ds', 'ds.id', '=', 'd.status_id')
            ->join('um_users_status as us', 'us.id', '=', 'u.status_id')
            ->whereNull('d.deleted_at')
            ->whereNull('d.deactivated')
            ->where('ds.code', 'active')
            ->whereNull('u.deleted_at')
            ->where('us.code', 'active')
            ->whereNotNull('d.location')
            ->whereExists(function (Builder $role) use ($userMorph): void {
                $role->selectRaw('1')
                    ->from('um_model_has_roles as mr')
                    ->join('um_roles as r', 'r.id', '=', 'mr.role_id')
                    ->whereColumn('mr.model_id', 'u.id')
                    ->where('mr.model_type', $userMorph)
                    ->where('r.name', 'Driver')
                    ->where('r.guard_name', 'web');
            });
    }
}
