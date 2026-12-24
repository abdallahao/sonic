<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_carts', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('buyer_id');
            $table->unsignedBigInteger('vendor_id');
            $table->timestamps();

            // One cart per buyer; the named index also serves the buyer FK on SQLite.
            $table->unique('buyer_id', 'pm_carts_buyer_id_uq');
            // Explicit index for the vendor FK; the unique index leads with buyer_id.
            $table->index('vendor_id', 'pm_carts_vendor_id_idx');

            // Carts are transient buyer records and disappear with the buyer or vendor.
            $table->foreign('buyer_id', 'pm_carts_buyer_id_fk')
                ->references('id')
                ->on('um_users')
                ->cascadeOnDelete();

            $table->foreign('vendor_id', 'pm_carts_vendor_id_fk')
                ->references('id')
                ->on('vn_vendors')
                ->cascadeOnDelete();
        });

        Schema::create('pm_cart_items', function (Blueprint $table): void {
            $table->id();
            // Match pm_carts.id and pm_product_variations.id (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('cart_id');
            $table->unsignedBigInteger('variation_id');
            // Quantity is unsigned; SQLite ignores the unsigned flag but stays compatible.
            $table->unsignedInteger('quantity');
            $table->timestamps();

            // A variation appears at most once per cart; leading cart_id also serves its FK.
            $table->unique(['cart_id', 'variation_id'], 'pm_cart_items_cart_variation_uq');
            // Explicit index for the variation FK; the unique index leads with cart_id.
            $table->index('variation_id', 'pm_cart_items_variation_id_idx');

            // Cart items belong to their cart and are removed when the cart is deleted.
            $table->foreign('cart_id', 'pm_cart_items_cart_id_fk')
                ->references('id')
                ->on('pm_carts')
                ->cascadeOnDelete();

            // Preserve cart lines by blocking deletion of a still-referenced variation.
            $table->foreign('variation_id', 'pm_cart_items_variation_id_fk')
                ->references('id')
                ->on('pm_product_variations')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parent so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_cart_items');
        Schema::dropIfExists('pm_carts');
    }
};
