<?php

namespace App\Services\Panel;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApprovalManagement
{
    public const TYPES = [
        'products' => 'pm_products',
        'coupons' => 'vn_coupons',
        'offers' => 'vn_offers',
        'ads' => 'core_ads',
    ];

    public function recordHash(string $type, object $row): string
    {
        $fields = [
            $type,
            (int) ($row->id ?? 0),
            (string) ($row->name ?? ''),
            (string) ($row->description ?? ''),
            (string) ($row->updated_at ?? ''),
            (int) ($row->admin_status ?? 0),
            (string) ($row->amount ?? ''),
            (string) ($row->value ?? ''),
            (string) ($row->starting_date ?? ''),
            (string) ($row->ended_date ?? ''),
        ];

        return hash('sha256', json_encode($fields));
    }

    public function update(string $type, object $row, int $statusId, ?string $expectedHash = null): void
    {
        DB::transaction(function () use ($type, $row, $statusId, $expectedHash): void {
            $query = DB::table(self::TYPES[$type])->where('id', $row->id);
            if ($type !== 'ads') {
                $query->whereNull('deleted_at');
            }
            $locked = $query->lockForUpdate()->first();
            if (! $locked || ($expectedHash !== null && $expectedHash !== '' && ! hash_equals($this->recordHash($type, $locked), $expectedHash))) {
                throw ValidationException::withMessages(['decision' => app()->getLocale() === 'ar'
                    ? 'تغيّر هذا السجل بعد فتح الصفحة. حدّث الصفحة وراجع النسخة الأحدث.'
                    : 'This record changed after you opened it. Refresh and review the latest version.']);
            }
            $query->update([
                'admin_status' => (int) $statusId,
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<int, array{type: string, id: int}>  $items
     */
    public function bulkUpdate(array $items, int $statusId): int
    {
        abort_unless(in_array($this->statusCode($statusId), ['approved', 'rejected'], true), 422);
        $pending = $this->statusId('pending');
        abort_if($pending === null, 404);

        // Lock in consistent order. A stale selection rolls back the entire decision.
        usort($items, fn ($a, $b) => [$a['type'], $a['id']] <=> [$b['type'], $b['id']]);

        return DB::transaction(function () use ($items, $pending, $statusId): int {
            foreach ($items as $item) {
                $type = $item['type'];
                abort_unless(isset(self::TYPES[$type]), 422);
                $query = DB::table(self::TYPES[$type])->where('id', $item['id']);
                if ($type !== 'ads') {
                    $query->whereNull('deleted_at');
                }

                $row = $query->lockForUpdate()->first();
                if (! $row || (int) $row->admin_status !== $pending) {
                    throw ValidationException::withMessages(['items' => app()->getLocale() === 'ar'
                        ? 'تغيرت العناصر المحددة. حدّث الصفحة وأعد المحاولة.'
                        : 'The selection is no longer pending. Refresh and try again.']);
                }

                $query->update(['admin_status' => $statusId, 'updated_at' => now()]);
            }

            return count($items);
        });
    }

    public function detailQuery(string $type): Builder
    {
        if ($type === 'products') {
            return DB::table('pm_products as x')
                ->leftJoin('vn_vendors as v', 'v.id', '=', 'x.vendor_id')
                ->leftJoin('pm_categories as c', 'c.id', '=', 'x.category_id')
                ->leftJoin('core_currencies as cur', 'cur.id', '=', 'x.currency_id')
                ->leftJoin('pm_products_status as ps', 'ps.id', '=', 'x.status_id')
                ->select([
                    'x.id',
                    'x.product_code as code',
                    'x.name',
                    'x.description',
                    'v.company_name as vendor_name',
                    'c.name as category_name',
                    'cur.code as currency_code',
                    'ps.name as status_name',
                    'x.admin_status',
                    'x.created_at',
                    'x.updated_at',
                ]);
        }

        if ($type === 'coupons' || $type === 'offers') {
            $table = $type === 'coupons' ? 'vn_coupons' : 'vn_offers';

            return DB::table($table.' as x')
                ->leftJoin('vn_vendors as v', 'v.id', '=', 'x.vendor_id')
                ->leftJoin('vn_coupons_types as t', 't.id', '=', 'x.type_id')
                ->select([
                    'x.id',
                    'x.code',
                    'x.name',
                    'x.description',
                    'v.company_name as vendor_name',
                    't.name as status_name',
                    'x.status as status_active',
                    'x.amount',
                    'x.value',
                    'x.minimum_total',
                    'x.starting_date',
                    'x.ended_date',
                    'x.admin_status',
                    'x.created_at',
                    'x.updated_at',
                ]);
        }

        return DB::table('core_ads as x')
            ->leftJoin('vn_vendors as v', 'v.id', '=', 'x.vendor_id')
            ->select([
                'x.id',
                'x.name',
                'x.description',
                'v.company_name as vendor_name',
                'x.status as status_active',
                'x.starting_date',
                'x.ended_date',
                'x.admin_status',
                'x.created_at',
                'x.updated_at',
            ]);
    }

    public function statusId(string $code): ?int
    {
        $id = DB::table('um_admin_status_for_vendor_activities')->where('code', $code)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function statusCode(int|string $id): ?string
    {
        $code = DB::table('um_admin_status_for_vendor_activities')->where('id', $id)->value('code');

        return $code === null ? null : (string) $code;
    }
}
