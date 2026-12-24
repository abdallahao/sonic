<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pm_categories_status', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('pm_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            // Match pm_categories.id (unsigned bigint) for the explicit self FK.
            $table->unsignedBigInteger('parent_id')->nullable();
            // Match vn_types_of_vendors.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('vendor_type');
            $table->unsignedBigInteger('status_id');
            $table->timestamps();
            $table->softDeletes();

            // Null parent on hard delete keeps child categories instead of losing them.
            $table->foreign('parent_id')
                ->references('id')
                ->on('pm_categories')
                ->nullOnDelete();

            // Restrict vendor type deletion while categories still reference it.
            $table->foreign('vendor_type')
                ->references('id')
                ->on('vn_types_of_vendors')
                ->restrictOnDelete();

            // Restrict status deletion while categories still use it.
            $table->foreign('status_id')
                ->references('id')
                ->on('pm_categories_status')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('pm_categories');
        Schema::dropIfExists('pm_categories_status');
    }
};
