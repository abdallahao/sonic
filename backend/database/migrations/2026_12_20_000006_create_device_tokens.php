<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('um_users')->cascadeOnDelete();
            $t->foreignId('session_id')->constrained('personal_access_tokens')->cascadeOnDelete();
            $t->string('platform', 10);
            $t->string('token_hash', 64)->unique();
            $t->text('token');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
