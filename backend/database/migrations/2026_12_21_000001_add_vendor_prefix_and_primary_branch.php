<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vn_vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vn_vendors', 'product_code_prefix')) {
                $table->string('product_code_prefix', 4)->nullable()->unique()->after('company_name');
            }

            if (! Schema::hasColumn('vn_vendors', 'is_primary')) {
                $table->boolean('is_primary')->default(false)->after('parent_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vn_vendors', function (Blueprint $table): void {
            if (Schema::hasColumn('vn_vendors', 'product_code_prefix')) {
                $table->dropUnique(['product_code_prefix']);
                $table->dropColumn('product_code_prefix');
            }

            if (Schema::hasColumn('vn_vendors', 'is_primary')) {
                $table->dropColumn('is_primary');
            }
        });
    }
};
