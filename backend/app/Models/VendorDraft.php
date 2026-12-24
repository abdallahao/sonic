<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorDraft extends Model
{
    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
