<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccountTest extends TestCase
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
            'password' => 'old-password123',
        ], $overrides));

        $user->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();

        $user->assignRole($role);

        return $user;
    }

    public function test_account_rejects_guests_and_non_panel_roles(): void
    {
        $this->get(route('account'))->assertRedirect(route('login'));

        $buyer = $this->activeUser('User');
        $this->actingAs($buyer, 'web')
            ->get(route('account'))
            ->assertForbidden();
    }

    public function test_account_page_is_localized_and_contains_password_form(): void
    {
        $admin = $this->activeUser();

        $this->actingAs($admin, 'web')
            ->get(route('account'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('تغيير كلمة المرور')
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);

        $this->actingAs($admin, 'web')
            ->withSession(['locale' => 'en'])
            ->get(route('account'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Change password')
            ->assertSee('Current password')
            ->assertSee('New password')
            ->assertSee('Confirm password');
    }

    public function test_password_change_rejects_wrong_current_password_and_mismatched_confirmation(): void
    {
        $admin = $this->activeUser();
        $admin->createToken('current');
        $admin->createToken('other');

        $this->actingAs($admin, 'web')
            ->from(route('account'))
            ->post(route('account.password'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
            ])
            ->assertRedirect(route('account'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($admin, 'web')
            ->from(route('account'))
            ->post(route('account.password'), [
                'current_password' => 'old-password123',
                'password' => 'new-password123',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('account'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password123', $admin->refresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 2);
    }

    public function test_password_change_updates_password_and_revokes_tokens(): void
    {
        $admin = $this->activeUser();
        $admin->createToken('current');
        $admin->createToken('other');

        $this->actingAs($admin, 'web')
            ->from(route('account'))
            ->post(route('account.password.update'), [
                'current_password' => 'old-password123',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
            ])
            ->assertRedirect(route('account'))
            ->assertSessionHas('status');

        $admin->refresh();
        $this->assertTrue(Hash::check('new-password123', $admin->password));
        $this->assertFalse(Hash::check('old-password123', $admin->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_layout_navigation_shows_only_existing_role_appropriate_links(): void
    {
        Route::get('/test/users', fn () => 'users')->name('dash.users.index');
        Route::get('/test/products', fn () => 'products')->name('dash.products.index');
        Route::getRoutes()->refreshNameLookups();

        $this->assertTrue(Route::has('dash.users.index'));

        $admin = $this->activeUser('Admin');
        $this->actingAs($admin, 'web')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dash.users.index'), false)
            ->assertSee(route('dash.products.index'), false);

        $vendor = $this->activeUser('Vendor');
        $this->actingAs($vendor, 'web')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dash.products.index'), false)
            ->assertDontSee(route('dash.users.index'), false);
    }
}
