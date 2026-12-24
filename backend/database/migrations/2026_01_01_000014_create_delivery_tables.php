<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_order_state', function (Blueprint $table): void {
            $table->id();
            // Match referenced ids (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('status_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            // Preserve order history: restrict deletes while state rows exist.
            $table->foreign('order_id', 'pm_order_state_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();

            // Nullable refs preserve history when a driver or creator is removed.
            $table->foreign('driver_id', 'pm_order_state_driver_id_fk')
                ->references('id')
                ->on('dr_drivers')
                ->nullOnDelete();

            // Restrict vendor deletes that still have order-state history.
            $table->foreign('vendor_id', 'pm_order_state_vendor_id_fk')
                ->references('id')
                ->on('vn_vendors')
                ->restrictOnDelete();

            $table->foreign('status_id', 'pm_order_state_status_id_fk')
                ->references('id')
                ->on('pm_order_status')
                ->restrictOnDelete();

            $table->foreign('created_by', 'pm_order_state_created_by_fk')
                ->references('id')
                ->on('um_users')
                ->nullOnDelete();
        });

        Schema::create('pm_driver_order_state', function (Blueprint $table): void {
            $table->id();
            // Match referenced ids (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('status_id');
            // State change timestamp from the business flow.
            $table->timestamp('time');
            $table->timestamps();

            // Preserve driver state history on order and driver deletes.
            $table->foreign('order_id', 'pm_driver_order_state_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();

            $table->foreign('driver_id', 'pm_driver_order_state_driver_id_fk')
                ->references('id')
                ->on('dr_drivers')
                ->restrictOnDelete();

            $table->foreign('status_id', 'pm_driver_order_state_status_id_fk')
                ->references('id')
                ->on('pm_order_status')
                ->restrictOnDelete();
        });

        Schema::create('dr_driver_orders_buffering', function (Blueprint $table): void {
            $table->id();
            // Match referenced ids (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('driver_id');
            // String instead of enum keeps SQLite and other drivers compatible.
            $table->string('status')->default('pending');
            $table->timestamps();

            // A driver buffers an order only once.
            $table->unique(['order_id', 'driver_id'], 'dr_driver_orders_buffering_order_driver_uq');
            // Explicit index for the driver FK; the unique index leads with order_id.
            $table->index('driver_id', 'dr_driver_orders_buffering_driver_id_idx');

            $table->foreign('order_id', 'dr_driver_orders_buffering_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->cascadeOnDelete();

            $table->foreign('driver_id', 'dr_driver_orders_buffering_driver_id_fk')
                ->references('id')
                ->on('dr_drivers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('dr_driver_orders_buffering');
        Schema::dropIfExists('pm_driver_order_state');
        Schema::dropIfExists('pm_order_state');
    }
};
