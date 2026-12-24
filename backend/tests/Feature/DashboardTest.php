<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_root_and_arabic_first_login_page_are_public(): void
    {
        $this->get('/')->assertOk();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('Sonic')
            ->assertSee('name="mobile_no"', false)
            ->assertSee('name="password"', false)
            ->assertSee('تسجيل الدخول');
    }

    public function test_active_admin_and_vendor_can_login_view_dashboard_and_logout(): void
    {
        foreach (['Admin', 'Vendor'] as $index => $role) {
            $user = $this->activeUser($role, [
                'full_name' => $role.' Sonic',
                'mobile_no' => '059100000'.$index,
            ]);

            $this->post(route('login'), [
                'mobile_no' => $user->mobile_no,
                'password' => 'password123',
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($user);

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Sonic')
                ->assertSee($role.' Sonic')
                ->assertSee('لوحة التحكم')
                ->assertSee('<table', false)
                ->assertSee('<caption>', false)
                ->assertSee('scope="col"', false);

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_rejects_bad_credentials_inactive_accounts_and_non_panel_roles(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0591111111']);
        $inactive = $this->activeUser('Admin', ['mobile_no' => '0591111112']);
        $inactive->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'inactive')->value('id'),
        ])->save();

        foreach (['User', 'Driver'] as $index => $role) {
            $this->activeUser($role, ['mobile_no' => '059111111'.(3 + $index)]);
        }

        // Four failures stay within the five-attempt login throttle window.
        $attempts = [
            ['mobile_no' => $admin->mobile_no, 'password' => 'wrong-password'],
            ['mobile_no' => $inactive->mobile_no, 'password' => 'password123'],
            ['mobile_no' => '0591111113', 'password' => 'password123'],
            ['mobile_no' => '0591111114', 'password' => 'password123'],
        ];

        foreach ($attempts as $payload) {
            $this->post(route('login'), $payload)
                ->assertSessionHasErrors('mobile_no');
            $this->assertGuest();
        }
    }

    public function test_dashboard_rejects_guests_inactive_users_and_non_panel_roles(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $buyer = $this->activeUser('User');
        $this->actingAs($buyer, 'web')
            ->get(route('dashboard'))
            ->assertForbidden();

        $suspendedAdmin = $this->activeUser('Admin');
        $suspendedAdmin->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'suspended')->value('id'),
        ])->save();

        $this->actingAs($suspendedAdmin, 'web')
            ->get(route('dashboard'))
            ->assertForbidden();

        $vendor = $this->activeUser('Vendor');
        $this->actingAs($vendor, 'web')
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        $admin = $this->activeUser('Admin', ['mobile_no' => '0591222222']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'mobile_no' => $admin->mobile_no,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('mobile_no');
        }

        $this->post(route('login'), [
            'mobile_no' => $admin->mobile_no,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_language_switch_persists_in_session_and_updates_direction(): void
    {
        $this->from(route('login'))
            ->post(route('language.switch', ['locale' => 'en']))
            ->assertRedirect(route('login'));
        $this->assertSame('en', session('locale'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false);

        $admin = $this->activeUser('Admin', ['mobile_no' => '0591333333']);
        $this->post(route('login'), [
            'mobile_no' => $admin->mobile_no,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Dashboard');

        $this->from(route('dashboard'))
            ->post(route('language.switch', ['locale' => 'ar']))
            ->assertRedirect(route('dashboard'));
        $this->assertSame('ar', session('locale'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('لوحة التحكم');

        $this->get('/language/fr')->assertNotFound();
    }
}
