<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
        $local = $mysql ? "CONCAT('+970',SUBSTR(mobile_no,2))" : "'+970' || SUBSTR(mobile_no,2)";
        $intl = $mysql ? "CONCAT('+',mobile_no)" : "'+' || mobile_no";
        $expression = "CASE WHEN LENGTH(mobile_no)=10 AND SUBSTR(mobile_no,1,3) IN ('059','056') THEN $local WHEN SUBSTR(mobile_no,1,1) IN ('+','0') THEN mobile_no ELSE $intl END";
        if (DB::table('um_users')->selectRaw("$expression AS canonical")->groupBy('canonical')->havingRaw('count(*) > 1')->exists()) {
            throw new RuntimeException('Duplicate normalized mobile numbers require manual reconciliation.');
        }
        Schema::table('um_users', function (Blueprint $t) use ($expression) {
            $t->string('mobile_normalized', 21)->virtualAs($expression)->unique();
        });
    }

    public function down(): void
    {
        Schema::table('um_users', function (Blueprint $t) {
            $t->dropUnique(['mobile_normalized']);
            $t->dropColumn('mobile_normalized');
        });
    }
};
