<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_products_status', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('pm_products', function (Blueprint $table): void {
            $table->id();
            $table->string('product_code')->unique();
            $table->string('name');
            $table->text('description');
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('currency_id');
            $table->unsignedBigInteger('status_id');
            $table->unsignedBigInteger('admin_status');
            // Rating summary defaults to zero for new products.
            $table->decimal('percentage_of_rating', 5, 2)->default(0);
            $table->unsignedInteger('number_of_raters')->default(0);
            // Null while active; set to the deactivation timestamp otherwise.
            $table->timestamp('deactivated')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Restrict hard deletes while products still reference these records.
            $table->foreign('category_id')
                ->references('id')
                ->on('pm_categories')
                ->restrictOnDelete();

            $table->foreign('vendor_id')
                ->references('id')
                ->on('vn_vendors')
                ->restrictOnDelete();

            $table->foreign('currency_id')
                ->references('id')
                ->on('core_currencies')
                ->restrictOnDelete();

            $table->foreign('status_id')
                ->references('id')
                ->on('pm_products_status')
                ->restrictOnDelete();

            $table->foreign('admin_status')
                ->references('id')
                ->on('um_admin_status_for_vendor_activities')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parent so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_products');
        Schema::dropIfExists('pm_products_status');
    }
};
