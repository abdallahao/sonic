<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class adminSmsPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activeUser(string $role = 'Admin', array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => 'password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    private function createSmsLog(string $mobile, array $overrides = []): int
    {
        return DB::table('um_sms_logs')->insertGetId(array_merge([
            'user_id' => null,
            'mobile_no' => $mobile,
            'provider_reference' => 'ref-1001',
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_guests_and_non_admin_roles_are_rejected_from_sms_route(): void
    {
        $this->createSmsLog('0599000100');

        $this->get(route('dash.sms.index'))->assertRedirect(route('login'));

        foreach (['Vendor', 'User'] as $role) {
            $user = $this->activeUser($role, ['mobile_no' => '05990001'.(strlen($role) + 1)]);

            $this->actingAs($user, 'web')
                ->get(route('dash.sms.index'))
                ->assertForbidden();
        }
    }

    public function test_admin_sees_bilingual_masked_paginated_metadata_without_otp(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0599000200']);
        $secretHash = 'otp-hash-must-not-render';

        DB::table('um_otps')->insert([
            'user_id' => $admin->id,
            'mobile_no' => '0599000201',
            'code_hash' => $secretHash,
            'purpose' => 'login',
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'verified_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 0; $i < 26; $i++) {
            $this->createSmsLog('05990002'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), [
                'user_id' => $i === 0 ? $admin->id : null,
                'provider_reference' => 'ref-'.$i,
                'status' => $i === 0 ? 'sent' : 'queued',
            ]);
        }

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'ar'])
            ->get(route('dash.sms.index'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('سجل رسائل SMS')
            ->assertSee('059*****20')
            ->assertDontSee('0599000220')
            ->assertDontSee($secretHash)
            ->assertSee('page=2', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.sms.index'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('SMS delivery log')
            ->assertSee('059*****20')
            ->assertDontSee($secretHash);

        // 26 rows paginate at 25 per page, newest first.
        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('dash.sms.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('059*****00')
            ->assertDontSee('0599000200')
            ->assertDontSee('ref-20');
    }
}
