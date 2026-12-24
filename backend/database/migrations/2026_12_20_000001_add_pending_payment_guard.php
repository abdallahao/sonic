<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pm_payments')->select('order_id')->where('status', 'pending')
            ->groupBy('order_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Multiple pending payments exist for an order. Reconcile them before migrating.');
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            // One atomic ALTER. Completed payments map to NULL and remain unrestricted.
            DB::statement("ALTER TABLE pm_payments
                ADD COLUMN pending_order_id BIGINT UNSIGNED
                    GENERATED ALWAYS AS (CASE WHEN status = 'pending' THEN order_id END) VIRTUAL,
                ADD UNIQUE INDEX pm_payments_one_pending (pending_order_id)");

            return;
        }

        DB::statement("CREATE UNIQUE INDEX pm_payments_one_pending ON pm_payments (order_id) WHERE status = 'pending'");
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE pm_payments DROP INDEX pm_payments_one_pending, DROP COLUMN pending_order_id');

            return;
        }

        DB::statement('DROP INDEX pm_payments_one_pending');
    }
};
