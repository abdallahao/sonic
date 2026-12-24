<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('um_otps', function (Blueprint $table): void {
            $table->id();
            // Match um_users.id (unsigned bigint) for the explicit FK.
            $table->unsignedBigInteger('user_id');
            $table->string('mobile_no', 20);
            // Only the OTP hash is stored; never the raw code.
            $table->string('code_hash');
            $table->string('purpose');
            $table->timestamp('expires_at');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('um_users')
                ->cascadeOnDelete();
        });

        Schema::create('um_sms_logs', function (Blueprint $table): void {
            $table->id();
            // Nullable so SMS audit rows can outlive a deleted user.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('mobile_no', 20);
            $table->string('provider_reference')->nullable();
            $table->string('status');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('um_users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Drop children first so SQLite foreign keys stay valid.
        Schema::dropIfExists('um_sms_logs');
        Schema::dropIfExists('um_otps');
    }
};
