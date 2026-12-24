<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('um_user_coupons', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('user_id');
            // One coupon application per order keeps discount records unambiguous.
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('coupon_id');
            $table->decimal('value', 12, 2);
            $table->timestamps();

            // One coupon row per order; leading order_id also supports its FK.
            $table->unique('order_id', 'um_user_coupons_order_id_uq');
            // Explicit indexes for secondary FKs not covered by the unique key.
            $table->index('user_id', 'um_user_coupons_user_id_idx');
            $table->index('coupon_id', 'um_user_coupons_coupon_id_idx');

            // Restrict deletes so discount history is never cascaded away.
            $table->foreign('user_id', 'um_user_coupons_user_id_fk')
                ->references('id')
                ->on('um_users')
                ->restrictOnDelete();

            $table->foreign('order_id', 'um_user_coupons_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();

            $table->foreign('coupon_id', 'um_user_coupons_coupon_id_fk')
                ->references('id')
                ->on('vn_coupons')
                ->restrictOnDelete();
        });

        Schema::create('um_user_offers', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('offer_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('value', 12, 2);
            $table->timestamps();

            // An offer applies once per product per order; leading order_id also supports its FK.
            $table->unique(['order_id', 'offer_id', 'product_id'], 'um_user_offers_order_offer_product_uq');
            // Explicit indexes for secondary FKs not covered by the unique key.
            $table->index('user_id', 'um_user_offers_user_id_idx');
            $table->index('offer_id', 'um_user_offers_offer_id_idx');
            $table->index('product_id', 'um_user_offers_product_id_idx');

            // Restrict deletes so offer history is never cascaded away.
            $table->foreign('user_id', 'um_user_offers_user_id_fk')
                ->references('id')
                ->on('um_users')
                ->restrictOnDelete();

            $table->foreign('order_id', 'um_user_offers_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();

            $table->foreign('offer_id', 'um_user_offers_offer_id_fk')
                ->references('id')
                ->on('vn_offers')
                ->restrictOnDelete();

            $table->foreign('product_id', 'um_user_offers_product_id_fk')
                ->references('id')
                ->on('pm_products')
                ->restrictOnDelete();
        });

        Schema::create('pm_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('provider');
            // Provider reference must be unique to prevent duplicate payment records.
            $table->string('transaction_reference')->unique();
            $table->string('status');
            $table->decimal('amount', 12, 2);
            $table->unsignedBigInteger('currency_id');
            // Null until the provider confirms the payment.
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // Explicit index for the currency FK; order_id is indexed below.
            $table->index('order_id', 'pm_payments_order_id_idx');
            $table->index('currency_id', 'pm_payments_currency_id_idx');

            // Restrict deletes so payment history is preserved with its parents.
            $table->foreign('order_id', 'pm_payments_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();

            $table->foreign('currency_id', 'pm_payments_currency_id_fk')
                ->references('id')
                ->on('core_currencies')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_payments');
        Schema::dropIfExists('um_user_offers');
        Schema::dropIfExists('um_user_coupons');
    }
};
