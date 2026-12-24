<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_product_variations', function (Blueprint $table): void {
            $table->id();
            // Match pm_products.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('quantity');
            // Price is non-negative; decimal()->unsigned() adds the unsigned constraint explicitly.
            $table->decimal('price', 12, 2)->unsigned();
            $table->timestamps();
            $table->softDeletes();

            // Variations are owned by their product; hard-deleting a product removes them.
            $table->foreign('product_id', 'pm_prod_vars_product_fk')
                ->references('id')
                ->on('pm_products')
                ->cascadeOnDelete();
        });

        Schema::create('pm_product_variation_attributes', function (Blueprint $table): void {
            $table->id();
            // Match variation and attribute lookup ids (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('variation_id');
            $table->unsignedBigInteger('type_id');
            $table->unsignedBigInteger('value_id');
            $table->timestamps();

            // One value per attribute type per variation; leading column also serves the variation FK.
            $table->unique(['variation_id', 'type_id'], 'pm_var_attrs_var_type_uq');
            // Separate indexes support lookups/constraints on the remaining FK columns.
            $table->index('type_id', 'pm_var_attrs_type_idx');
            $table->index('value_id', 'pm_var_attrs_value_idx');

            // Mapping rows are owned by their variation and disappear with it.
            $table->foreign('variation_id', 'pm_var_attrs_var_fk')
                ->references('id')
                ->on('pm_product_variations')
                ->cascadeOnDelete();

            // Preserve variation assignments by blocking deletion of referenced catalog rows.
            $table->foreign('type_id', 'pm_var_attrs_type_fk')
                ->references('id')
                ->on('pm_product_attribute_types')
                ->restrictOnDelete();

            $table->foreign('value_id', 'pm_var_attrs_value_fk')
                ->references('id')
                ->on('pm_product_attribute_type_values')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parent so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_product_variation_attributes');
        Schema::dropIfExists('pm_product_variations');
    }
};
