<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dr_drivers_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('dr_drivers_status', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('dr_drivers', function (Blueprint $table): void {
            $table->id();
            $table->json('location')->nullable();
            $table->string('driving_license_no')->unique();
            $table->date('driving_license_ended');
            // Match um_users.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('user_id')->unique();
            // Match lookup ids (unsigned bigint) for explicit FKs.
            $table->unsignedBigInteger('type_id');
            $table->unsignedBigInteger('status_id');
            // Nullable until deactivation; timestamp matches vendor contract.
            $table->timestamp('deactivated')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Required profile owner: hard-deleting the user removes the driver row.
            $table->foreign('user_id')
                ->references('id')
                ->on('um_users')
                ->cascadeOnDelete();

            // Restrict lookup deletion while drivers still reference a type/status.
            $table->foreign('type_id')
                ->references('id')
                ->on('dr_drivers_types')
                ->restrictOnDelete();

            $table->foreign('status_id')
                ->references('id')
                ->on('dr_drivers_status')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parents so SQLite foreign keys stay valid.
        Schema::dropIfExists('dr_drivers');
        Schema::dropIfExists('dr_drivers_status');
        Schema::dropIfExists('dr_drivers_types');
    }
};
