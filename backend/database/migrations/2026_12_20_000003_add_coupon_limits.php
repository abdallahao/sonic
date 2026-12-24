<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vn_coupons', function (Blueprint $t) {
            $t->unsignedInteger('max_uses_per_user')->nullable();
            $t->boolean('is_public')->default(true);
        });
        Schema::table('um_user_coupons', fn (Blueprint $t) => $t->index(['coupon_id', 'user_id'], 'coupon_per_buyer'));
    }

    public function down(): void
    {
        Schema::table('um_user_coupons', fn (Blueprint $t) => $t->dropIndex('coupon_per_buyer'));
        Schema::table('vn_coupons', fn (Blueprint $t) => $t->dropColumn(['max_uses_per_user', 'is_public']));
    }
};
