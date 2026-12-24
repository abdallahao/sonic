<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_required_unique_indexes_exist(): void
    {
        $uniqueIndexes = [
            ['pm_products', ['product_code']],
            ['um_favorites', ['user_id', 'product_id']],
            ['pm_cart_items', ['cart_id', 'variation_id']],
            ['pm_orders', ['buyer_id', 'idempotency_key']],
            ['pm_payments', ['transaction_reference']],
            ['dr_driver_orders_buffering', ['order_id', 'driver_id']],
        ];

        // Column arrays assert the indexed columns and unique flag, not just index names.
        foreach ($uniqueIndexes as [$table, $columns]) {
            $this->assertTrue(
                Schema::hasIndex($table, $columns, 'unique'),
                sprintf('Missing unique index on %s(%s).', $table, implode(', ', $columns)),
            );
        }
    }

    public function test_pm_order_details_foreign_keys_are_configured(): void
    {
        $expectedForeignKeys = [
            [
                'columns' => ['order_id'],
                'foreign_table' => 'pm_orders',
                'foreign_columns' => ['id'],
                'on_delete' => 'restrict',
            ],
            [
                'columns' => ['product_id'],
                'foreign_table' => 'pm_products',
                'foreign_columns' => ['id'],
                'on_delete' => 'restrict',
            ],
            [
                'columns' => ['variation_id'],
                'foreign_table' => 'pm_product_variations',
                'foreign_columns' => ['id'],
                'on_delete' => 'restrict',
            ],
        ];

        $foreignKeys = Schema::getForeignKeys('pm_order_details');

        // Verify each FK target and delete rule so weakened constraints fail the test.
        foreach ($expectedForeignKeys as $expected) {
            $matched = collect($foreignKeys)->contains(
                fn (array $foreignKey): bool => $foreignKey['columns'] === $expected['columns']
                    && $foreignKey['foreign_table'] === $expected['foreign_table']
                    && $foreignKey['foreign_columns'] === $expected['foreign_columns']
                    && $foreignKey['on_delete'] === $expected['on_delete'],
            );

            $this->assertTrue(
                $matched,
                sprintf(
                    'Missing expected foreign key on pm_order_details(%s) -> %s(%s) with restrict delete.',
                    implode(', ', $expected['columns']),
                    $expected['foreign_table'],
                    implode(', ', $expected['foreign_columns']),
                ),
            );
        }
    }
}
