<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_order_status', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('pm_orders', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('buyer_id');
            $table->unsignedBigInteger('seller_id');
            // Nullable because an order may not have a driver assigned yet.
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('address_book_id');
            // JSON is stored as TEXT on SQLite and native JSON elsewhere.
            $table->json('location');
            $table->decimal('total', 12, 2);
            $table->decimal('delivery_fee', 12, 2);
            $table->decimal('after_discount', 12, 2);
            $table->unsignedBigInteger('last_status');
            $table->string('checkout_status');
            $table->string('idempotency_key');
            // Null until the driver reaches the order location.
            $table->timestamp('order_driver_reach_time')->nullable();
            $table->timestamps();

            // One idempotency key per buyer; leading buyer_id also supports its FK.
            $table->unique(['buyer_id', 'idempotency_key'], 'pm_orders_buyer_idempotency_uq');

            // Restrict deletes so order history is never cascaded away.
            $table->foreign('buyer_id', 'pm_orders_buyer_id_fk')
                ->references('id')
                ->on('um_users')
                ->restrictOnDelete();

            $table->foreign('seller_id', 'pm_orders_seller_id_fk')
                ->references('id')
                ->on('vn_vendors')
                ->restrictOnDelete();

            $table->foreign('driver_id', 'pm_orders_driver_id_fk')
                ->references('id')
                ->on('dr_drivers')
                ->restrictOnDelete();

            $table->foreign('address_book_id', 'pm_orders_address_book_id_fk')
                ->references('id')
                ->on('um_address_books')
                ->restrictOnDelete();

            $table->foreign('last_status', 'pm_orders_last_status_fk')
                ->references('id')
                ->on('pm_order_status')
                ->restrictOnDelete();
        });

        Schema::create('pm_order_details', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variation_id');
            $table->unsignedInteger('quantity');
            $table->decimal('price', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();

            // Restrict deletes so order line history is preserved with its parents.
            $table->foreign('order_id', 'pm_order_details_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();

            $table->foreign('product_id', 'pm_order_details_product_id_fk')
                ->references('id')
                ->on('pm_products')
                ->restrictOnDelete();

            $table->foreign('variation_id', 'pm_order_details_variation_id_fk')
                ->references('id')
                ->on('pm_product_variations')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_order_details');
        Schema::dropIfExists('pm_orders');
        Schema::dropIfExists('pm_order_status');
    }
};
