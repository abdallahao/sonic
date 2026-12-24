<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Address extends Model
{
    use SoftDeletes;

    /** @var string */
    protected $table = 'um_address_books';

    // user_id stays out of fillable so ownership is only set from the auth token.
    /** @var array<int, string> */
    protected $fillable = ['name', 'details', 'mobile_no', 'location'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
