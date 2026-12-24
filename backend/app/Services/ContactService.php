<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ContactService
{
    public function submit(array $row): int
    {
        return DB::table('cms_contact_us')->insertGetId($row);
    }
}
