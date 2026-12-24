<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pm_categories', function (Blueprint $t) {
            $t->foreignId('vendor_id')->nullable()->constrained('vn_vendors');
            $t->boolean('requests_public')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('pm_categories', function (Blueprint $t) {
            $t->dropConstrainedForeignId('vendor_id');
            $t->dropColumn('requests_public');
        });
    }
};
