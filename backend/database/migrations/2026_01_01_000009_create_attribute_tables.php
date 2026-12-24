<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_product_attribute_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();

            // Attribute type names are globally unique; explicit short index name stays under 64 chars.
            $table->unique('name', 'pm_attr_types_name_uq');
        });

        Schema::create('pm_product_attribute_type_values', function (Blueprint $table): void {
            $table->id();
            // Match pm_product_attribute_types.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('attribute_type_id');
            $table->string('name');
            $table->timestamps();

            // Values are unique per type; the composite index also serves the FK column.
            $table->unique(['attribute_type_id', 'name'], 'pm_attr_vals_type_name_uq');

            // Values are owned by their type; hard-deleting a type removes its values.
            $table->foreign('attribute_type_id', 'pm_attr_vals_type_fk')
                ->references('id')
                ->on('pm_product_attribute_types')
                ->cascadeOnDelete();
        });

        Schema::create('pm_product_category_attribute_types', function (Blueprint $table): void {
            $table->id();
            // Match pm_categories.id and pm_product_attribute_types.id (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('attribute_type_id');
            $table->timestamps();

            // A type can attach to a category only once.
            $table->unique(
                ['category_id', 'attribute_type_id'],
                'pm_cat_attr_types_cat_type_uq'
            );
            // Explicit index for the second FK column; the unique index leads with category_id.
            $table->index('attribute_type_id', 'pm_cat_attr_types_type_idx');

            // Pivot rows are owned by both sides; hard-deleting either removes the link.
            $table->foreign('category_id', 'pm_cat_attr_types_cat_fk')
                ->references('id')
                ->on('pm_categories')
                ->cascadeOnDelete();

            $table->foreign('attribute_type_id', 'pm_cat_attr_types_type_fk')
                ->references('id')
                ->on('pm_product_attribute_types')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_product_category_attribute_types');
        Schema::dropIfExists('pm_product_attribute_type_values');
        Schema::dropIfExists('pm_product_attribute_types');
    }
};
