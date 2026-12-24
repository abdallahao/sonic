<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['full_name', 'first_name', 'last_name', 'mobile_no', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'mobile_normalized', 'staff_vendor_id'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /** @use HasFactory<UserFactory> */
    use HasImages;

    /** @var string */
    protected $table = 'um_users';

    // status_id is system-managed, never mass assignable.
    /** @var array<int, string> */
    protected $guarded = ['status_id'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mobile_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isVerifiedActive(): bool
    {
        $activeId = DB::table('um_users_status')->where('code', 'active')->value('id');

        return $this->mobile_verified_at !== null
            && $activeId !== null
            && (int) $this->status_id === (int) $activeId;
    }

    public function isActive(): bool
    {
        return $this->status_id !== null
            && DB::table('um_users_status')->where('id', $this->status_id)->value('code') === 'active';
    }
}
