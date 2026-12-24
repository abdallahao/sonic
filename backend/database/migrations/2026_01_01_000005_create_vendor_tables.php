<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vn_types_of_vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            // Vendors are active by default until explicitly disabled.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vn_vendors_status', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('um_admin_status_for_vendor_activities', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('vn_vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->text('description');
            // JSON is stored as TEXT on SQLite and native JSON elsewhere.
            $table->json('location');
            $table->decimal('maximum_distance', 8, 2);
            $table->time('starting_time');
            $table->time('closing_time');
            // Match vn_vendors.id (unsigned bigint) for the explicit self FK.
            $table->unsignedBigInteger('parent_id')->nullable();
            // Match um_users.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('type_id');
            $table->unsignedBigInteger('status_id');
            // Null while active; set to the deactivation timestamp otherwise.
            $table->timestamp('deactivated')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('parent_id')
                ->references('id')
                ->on('vn_vendors')
                ->nullOnDelete();

            $table->foreign('user_id')
                ->references('id')
                ->on('um_users')
                ->cascadeOnDelete();

            $table->foreign('type_id')
                ->references('id')
                ->on('vn_types_of_vendors')
                ->restrictOnDelete();

            $table->foreign('status_id')
                ->references('id')
                ->on('vn_vendors_status')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('vn_vendors');
        Schema::dropIfExists('um_admin_status_for_vendor_activities');
        Schema::dropIfExists('vn_vendors_status');
        Schema::dropIfExists('vn_types_of_vendors');
    }
};
