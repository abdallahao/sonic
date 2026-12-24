<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('um_users', fn (Blueprint $t) => $t->foreignId('staff_vendor_id')->nullable()->constrained('vn_vendors'));
        Schema::create('vendor_drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained('vn_vendors');
            $t->foreignId('author_id')->constrained('um_users');
            $t->foreignId('product_id')->nullable()->constrained('pm_products');
            $t->string('kind', 16);
            $t->string('stage', 16)->default('vendor');
            $t->json('payload');
            $t->string('version', 64)->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'stage']);
            $t->index(['stage', 'id']);
        });
        DB::table('um_roles')->insertOrIgnore(['name' => 'VendorStaff', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_drafts');
        Schema::table('um_users', fn (Blueprint $t) => $t->dropConstrainedForeignId('staff_vendor_id'));
    }
};
