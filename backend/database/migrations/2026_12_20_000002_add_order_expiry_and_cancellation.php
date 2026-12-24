<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pm_orders', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 32)->nullable();
            $table->index(['checkout_status', 'expires_at'], 'pm_orders_due');
        });
    }

    public function down(): void
    {
        Schema::table('pm_orders', function (Blueprint $table) {
            $table->dropIndex('pm_orders_due');
            $table->dropColumn(['expires_at', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
