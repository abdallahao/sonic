<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dr_drivers', function (Blueprint $t) {
            $t->boolean('is_online')->default(false);
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('location_updated_at')->nullable();
            $t->index(['is_online', 'location_updated_at'], 'drivers_available');
        });
        Schema::table('dr_driver_orders_buffering', fn (Blueprint $t) => $t->timestamp('expires_at')->nullable());
        Schema::table('pm_orders', function (Blueprint $t) {
            $t->timestamp('dispatch_due_at')->nullable()->index();
            $t->unsignedInteger('dispatch_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pm_orders', function (Blueprint $t) {
            $t->dropIndex(['dispatch_due_at']);
            $t->dropColumn(['dispatch_due_at', 'dispatch_attempts']);
        });
        Schema::table('dr_driver_orders_buffering', fn (Blueprint $t) => $t->dropColumn('expires_at'));
        Schema::table('dr_drivers', function (Blueprint $t) {
            $t->dropIndex('drivers_available');
            $t->dropColumn(['is_online', 'last_seen_at', 'location_updated_at']);
        });
    }
};
