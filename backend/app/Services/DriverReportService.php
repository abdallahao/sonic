<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class DriverReportService
{
    public function totals(int $driverId): array
    {
        $now = now();
        $counts = DB::table('pm_driver_order_state as h')
            ->join('pm_order_status as s', 's.id', '=', 'h.status_id')
            ->where('s.code', 'delivered')->where('h.driver_id', $driverId)
            ->whereBetween('h.time', [$now->copy()->startOfYear(), $now])
            ->selectRaw('COUNT(DISTINCT CASE WHEN h.time >= ? THEN h.order_id END) AS today, COUNT(DISTINCT CASE WHEN h.time >= ? THEN h.order_id END) AS monthly, COUNT(DISTINCT h.order_id) AS yearly', [$now->copy()->startOfDay(), $now->copy()->startOfMonth()])
            ->first();

        return ['day' => (int) $counts->today, 'month' => (int) $counts->monthly, 'year' => (int) $counts->yearly];
    }

    public function deliveredTimes(int $driverId, array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $deliveredId = (int) DB::table('pm_order_status')->where('code', 'delivered')->value('id');

        return DB::table('pm_driver_order_state')
            ->where('driver_id', $driverId)
            ->where('status_id', $deliveredId)
            ->whereIn('order_id', $orderIds)
            ->groupBy('order_id')
            ->pluck(DB::raw('MAX(time)'), 'order_id')
            ->mapWithKeys(fn ($time, $id): array => [(int) $id => (string) $time])
            ->all();
    }

    public function statusIds(array $codes): array
    {
        return DB::table('pm_order_status')
            ->whereIn('code', $codes)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
