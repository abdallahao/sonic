<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('um_ratings', function (Blueprint $table): void {
            $table->id();
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('order_id');
            // Polymorphic target is nullable and cannot have a foreign key.
            $table->nullableMorphs('rateable');
            // Enum compiles to a portable CHECK constraint on SQLite.
            $table->enum('rating', ['1', '2', '3', '4', '5']);
            // Free-text feedback is optional.
            $table->text('feedback')->nullable();
            $table->timestamps();

            // One rating per user/order/product; leading user_id also supports its FK.
            $table->unique(['user_id', 'order_id', 'product_id'], 'um_ratings_user_order_product_uq');
            // Explicit indexes for secondary FKs not covered by the unique key.
            $table->index('order_id', 'um_ratings_order_id_idx');
            $table->index('product_id', 'um_ratings_product_id_idx');

            // Restrict deletes so rating history is never cascaded away.
            $table->foreign('user_id', 'um_ratings_user_id_fk')
                ->references('id')
                ->on('um_users')
                ->restrictOnDelete();

            $table->foreign('product_id', 'um_ratings_product_id_fk')
                ->references('id')
                ->on('pm_products')
                ->restrictOnDelete();

            $table->foreign('order_id', 'um_ratings_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();
        });

        Schema::create('um_reasons', function (Blueprint $table): void {
            $table->id();
            // Polymorphic target is nullable and cannot have a foreign key.
            $table->nullableMorphs('reasonable');
            // Match referenced tables' unsigned bigint ids for explicit FKs.
            $table->unsignedBigInteger('order_id');
            $table->string('reason');
            // Optional external order reference.
            $table->string('order_no')->nullable();
            $table->timestamps();

            // Explicit index for the order FK.
            $table->index('order_id', 'um_reasons_order_id_idx');

            // Restrict deletes so reason history is preserved with its order.
            $table->foreign('order_id', 'um_reasons_order_id_fk')
                ->references('id')
                ->on('pm_orders')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop children before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('um_reasons');
        Schema::dropIfExists('um_ratings');
    }
};
