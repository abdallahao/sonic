<?php

namespace App\Services\Panel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class LookupManagement
{
    public function __construct(private readonly PanelContext $panel) {}

    public const SEEDED_CODES = [
        'um_users_status' => ['active', 'inactive', 'suspended'],
        'vn_types_of_vendors' => ['restaurant', 'grocery', 'pharmacy'],
        'vn_vendors_status' => ['active', 'inactive', 'pending'],
        'pm_products_status' => ['active', 'inactive'],
        'pm_categories_status' => ['active', 'inactive'],
        'pm_order_status' => [
            'pending_payment', 'paid', 'confirmed', 'preparing', 'ready',
            'assigned', 'picked_up', 'on_the_way', 'delivered', 'cancelled',
        ],
        'dr_drivers_types' => ['car', 'motorcycle', 'bicycle'],
        'dr_drivers_status' => ['active', 'inactive', 'suspended'],
    ];

    public const TABLES = [
        'um_users_status' => 'user_status',
        'vn_types_of_vendors' => 'vendor_types',
        'vn_vendors_status' => 'vendor_status',
        'pm_products_status' => 'product_status',
        'pm_categories_status' => 'category_status',
        'pm_order_status' => 'order_status',
        'dr_drivers_types' => 'driver_types',
        'dr_drivers_status' => 'driver_status',
    ];

    public function index(Request $request): array
    {
        $this->panel->authorizeAdmin($request);

        $groups = [];

        foreach (self::TABLES as $table => $labelKey) {
            $groups[] = [
                'table' => $table,
                'label_key' => $labelKey,
                'rows' => DB::table($table)->orderBy('id')->get(),
                'has_active' => $this->hasActiveColumn($table),
                'seeded' => self::SEEDED_CODES[$table],
            ];
        }

        return [
            'groups' => $groups,
        ];
    }

    public function store(string $table, array $row): void
    {
        DB::table($table)->insert($row);
    }

    public function update(string $table, object $row, array $values): void
    {
        DB::table($table)->where('id', $row->id)->update($values);
    }

    public function destroy(string $table, object $row): void
    {
        DB::table($table)->where('id', $row->id)->delete();
    }

    public function findRow(string $table, string $id): object
    {
        $row = ctype_digit($id)
            ? DB::table($table)->where('id', (int) $id)->first()
            : null;

        abort_if($row === null, 404);

        return $row;
    }

    public function hasActiveColumn(string $table): bool
    {
        return $table === 'vn_types_of_vendors';
    }
}
