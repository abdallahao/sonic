<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('um_address_books', function (Blueprint $table): void {
            $table->id();
            // Match um_users.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->text('details');
            $table->string('mobile_no', 20);
            // JSON is stored as TEXT on SQLite and native JSON elsewhere.
            $table->json('location');
            $table->timestamps();
            $table->softDeletes();

            // Address book rows belong to the user; hard-deleting a user removes them.
            $table->foreign('user_id', 'um_address_books_user_id_fk')
                ->references('id')
                ->on('um_users')
                ->cascadeOnDelete();
        });

        Schema::create('um_favorites', function (Blueprint $table): void {
            $table->id();
            // Match um_users.id and pm_products.id (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');
            $table->timestamps();

            // A user can favorite a product only once.
            $table->unique(['user_id', 'product_id'], 'um_favorites_user_product_uq');
            // Explicit index for the product FK; the unique index leads with user_id.
            $table->index('product_id', 'um_favorites_product_id_idx');

            // Favorites are hard-deleted links owned by both sides.
            $table->foreign('user_id', 'um_favorites_user_id_fk')
                ->references('id')
                ->on('um_users')
                ->cascadeOnDelete();

            $table->foreign('product_id', 'um_favorites_product_id_fk')
                ->references('id')
                ->on('pm_products')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child tables before their parent tables so SQLite foreign keys stay valid.
        Schema::dropIfExists('um_favorites');
        Schema::dropIfExists('um_address_books');
    }
};
