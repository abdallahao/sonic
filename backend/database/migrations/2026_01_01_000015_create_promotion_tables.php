<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vn_coupons_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('vn_coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('vendor_id');
            $table->boolean('status');
            $table->unsignedBigInteger('admin_status');
            // Unsigned usage cap for the coupon; negative counts are invalid.
            $table->unsignedInteger('amount');
            $table->decimal('value', 12, 2);
            $table->decimal('minimum_total', 12, 2);
            $table->date('starting_date');
            $table->date('ended_date');
            $table->unsignedBigInteger('type_id');
            $table->timestamps();
            $table->softDeletes();

            // Restrict hard deletes while coupons still reference these records.
            $table->foreign('vendor_id', 'vn_coupons_vendor_id_fk')
                ->references('id')
                ->on('vn_vendors')
                ->restrictOnDelete();

            $table->foreign('admin_status', 'vn_coupons_admin_status_fk')
                ->references('id')
                ->on('um_admin_status_for_vendor_activities')
                ->restrictOnDelete();

            $table->foreign('type_id', 'vn_coupons_type_id_fk')
                ->references('id')
                ->on('vn_coupons_types')
                ->restrictOnDelete();
        });

        Schema::create('vn_offers', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('vendor_id');
            $table->boolean('status');
            $table->unsignedBigInteger('admin_status');
            // Unsigned usage cap for the offer; negative counts are invalid.
            $table->unsignedInteger('amount');
            $table->decimal('value', 12, 2);
            $table->decimal('minimum_total', 12, 2);
            $table->date('starting_date');
            $table->date('ended_date');
            $table->unsignedBigInteger('type_id');
            $table->timestamps();
            $table->softDeletes();

            // Restrict hard deletes while offers still reference these records.
            $table->foreign('vendor_id', 'vn_offers_vendor_id_fk')
                ->references('id')
                ->on('vn_vendors')
                ->restrictOnDelete();

            $table->foreign('admin_status', 'vn_offers_admin_status_fk')
                ->references('id')
                ->on('um_admin_status_for_vendor_activities')
                ->restrictOnDelete();

            $table->foreign('type_id', 'vn_offers_type_id_fk')
                ->references('id')
                ->on('vn_coupons_types')
                ->restrictOnDelete();
        });

        Schema::create('vn_offers_products', function (Blueprint $table): void {
            $table->id();
            // Match vn_offers.id and pm_products.id (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('offer_id');
            $table->unsignedBigInteger('product_id');
            $table->timestamps();

            // A product can belong to an offer only once; leading offer_id also supports its FK.
            $table->unique(['offer_id', 'product_id'], 'vn_offers_products_offer_product_uq');
            // Explicit index for the product FK; the unique index leads with offer_id.
            $table->index('product_id', 'vn_offers_products_product_id_idx');

            // Pivot rows are attachments owned by both sides; hard deletes remove the link.
            $table->foreign('offer_id', 'vn_offers_products_offer_id_fk')
                ->references('id')
                ->on('vn_offers')
                ->cascadeOnDelete();

            $table->foreign('product_id', 'vn_offers_products_product_id_fk')
                ->references('id')
                ->on('pm_products')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('vn_offers_products');
        Schema::dropIfExists('vn_offers');
        Schema::dropIfExists('vn_coupons');
        Schema::dropIfExists('vn_coupons_types');
    }
};
