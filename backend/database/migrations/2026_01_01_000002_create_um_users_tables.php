<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('um_users_status', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('um_users', function (Blueprint $table): void {
            $table->id();
            $table->string('national_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('full_name');
            // Match core_country_provinces.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('province_id')->nullable();
            $table->string('address')->nullable();
            // Mobile number is stored as VARCHAR(20) and must be unique.
            $table->string('mobile_no', 20)->unique();
            $table->string('email')->nullable()->unique();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->timestamp('mobile_verified_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            // Rating summary defaults to zero for new users.
            $table->decimal('rating_average', 5, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            // Nullable FKs preserve users when a referenced province or status is removed.
            $table->foreign('province_id')
                ->references('id')
                ->on('core_country_provinces')
                ->nullOnDelete();

            $table->foreign('status_id')
                ->references('id')
                ->on('um_users_status')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Drop child before parent so SQLite foreign keys stay valid.
        Schema::dropIfExists('um_users');
        Schema::dropIfExists('um_users_status');
    }
};
