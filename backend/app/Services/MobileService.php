<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

final class MobileService
{
    public function home(): Collection
    {

        $ads = DB::table('core_ads')->where('status', true)->whereDate('starting_date', '<=', today())->whereDate('ended_date', '>=', today())->whereIn('vendor_id', Vendor::active()->select('id'))->whereIn('admin_status', DB::table('um_admin_status_for_vendor_activities')->select('id')->where('code', 'approved'))->latest('id')->limit(10)->get(['id', 'vendor_id', 'name', 'description']);

        return $ads;
    }

    public function page(string $slug): object
    {
        $record = DB::table('cms_cms_terms')->where('type', $slug)->latest('id')->first(['type', 'content_text', 'content']);
        abort_unless($record, 404);

        return $record;
    }

    public function device(User $user, array $data): void
    {
        $session = $user->currentAccessToken();
        abort_unless($session instanceof PersonalAccessToken, 403);
        $row = ['token_hash' => hash('sha256', $data['token']), 'token' => Crypt::encryptString($data['token']), 'user_id' => $user->id, 'session_id' => $session->getKey(), 'platform' => $data['platform'], 'created_at' => now(), 'updated_at' => now()];
        DB::table('device_tokens')->upsert([$row], ['token_hash'], ['user_id', 'session_id', 'platform', 'updated_at', 'token']);
    }

    public function removeDevice(User $user, array $data): void
    {
        DB::table('device_tokens')->where('user_id', $user->id)->where('token_hash', hash('sha256', $data['token']))->delete();
    }
}
