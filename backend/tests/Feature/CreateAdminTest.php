<?php

namespace Tests\Feature;

use App\Console\Commands\CreateAdmin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @return array<int, mixed>
     */
    private function prompts(string $fullName = 'First Admin', string $mobile = '0599000001', string $password = 'secret-pass123', ?string $confirmation = null): array
    {
        return [
            'Full name' => $fullName,
            'Mobile number' => $mobile,
            'Password' => $password,
            'Confirm password' => $confirmation ?? $password,
        ];
    }

    private function runCommand(array $prompts, bool $production = false): PendingCommand
    {
        $command = $production
            ? $this->artisan('sonic:create-admin --force')->expectsConfirmation('Create the first web Admin in production?', 'yes')
            : $this->artisan('sonic:create-admin');

        foreach ($prompts as $question => $answer) {
            $command->expectsQuestion($question, $answer);
        }

        return $command;
    }

    public function test_command_is_registered_without_secret_options(): void
    {
        $this->assertArrayHasKey('sonic:create-admin', $this->app[Kernel::class]->all());

        $definition = (new CreateAdmin)->getDefinition();
        $this->assertSame(['force'], array_keys($definition->getOptions()));
        $this->assertFalse($definition->getOption('force')->acceptValue());
        $this->assertEmpty($definition->getArguments());
    }

    public function test_first_admin_is_created_active_verified_hashed_with_web_admin_role(): void
    {
        $this->runCommand($this->prompts())
            ->assertSuccessful();

        $user = User::query()->where('mobile_no', '0599000001')->sole();

        $this->assertSame('First Admin', $user->full_name);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertSame(
            DB::table('um_users_status')->where('code', 'active')->value('id'),
            $user->status_id
        );
        $this->assertNotSame('secret-pass123', $user->password);
        $this->assertTrue(Hash::check('secret-pass123', $user->password));
        $this->assertTrue($user->hasRole('Admin', 'web'));
        $this->assertSame('web', $user->roles()->sole()->guard_name);
    }

    public function test_existing_admin_refuses_creation_even_with_valid_input(): void
    {
        $existing = User::factory()->create(['mobile_no' => '0599000010', 'password' => 'secret-pass123']);
        $existing->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();
        $existing->assignRole('Admin');

        $this->artisan('sonic:create-admin')
            ->assertFailed();

        $this->assertDatabaseCount('um_users', 1);
        $this->assertDatabaseMissing('um_users', ['mobile_no' => '0599000002']);
    }

    public function test_soft_deleted_admin_still_blocks_creation(): void
    {
        $existing = User::factory()->create(['mobile_no' => '0599000012', 'password' => 'secret-pass123']);
        $existing->forceFill([
            'status_id' => DB::table('um_users_status')->where('code', 'active')->value('id'),
        ])->save();
        $existing->assignRole('Admin');
        $existing->delete();

        $this->artisan('sonic:create-admin')
            ->assertFailed();

        $this->assertSame(1, User::withTrashed()->count());
        $this->assertDatabaseMissing('um_users', ['mobile_no' => '0599000001']);
    }

    public function test_existing_non_admin_users_do_not_block_first_admin(): void
    {
        $user = User::factory()->create(['mobile_no' => '0599000011', 'password' => 'secret-pass123']);
        $user->assignRole('Vendor');

        $this->runCommand($this->prompts())
            ->assertSuccessful();

        $admin = User::query()->where('mobile_no', '0599000001')->sole();
        $this->assertTrue($admin->hasRole('Admin', 'web'));
        $this->assertTrue($user->fresh()->hasRole('Vendor', 'web'));
    }

    public function test_existing_non_admin_mobile_is_rejected_and_user_state_is_unchanged(): void
    {
        $existing = User::factory()->create([
            'mobile_no' => '0599000001',
            'password' => 'original-pass123',
        ]);
        $existing->assignRole('Vendor');

        $this->runCommand($this->prompts(fullName: 'Duplicate Mobile Admin', password: 'secret-pass123'))
            ->assertFailed();

        $existing->refresh();
        $this->assertDatabaseCount('um_users', 1);
        $this->assertDatabaseMissing('um_users', ['full_name' => 'Duplicate Mobile Admin']);
        $this->assertTrue(Hash::check('original-pass123', $existing->password));
        $this->assertTrue($existing->hasRole('Vendor', 'web'));
        $this->assertFalse($existing->hasRole('Admin', 'web'));
    }

    public function test_missing_active_status_or_web_admin_role_fails_without_creating_user(): void
    {
        DB::table('um_users_status')->where('code', 'active')->delete();

        $this->runCommand($this->prompts(mobile: '0599000002'))
            ->assertFailed();

        $this->assertDatabaseCount('um_users', 0);

        $this->seed(DatabaseSeeder::class);
        Role::query()
            ->where('name', 'Admin')
            ->where('guard_name', 'web')
            ->delete();

        $this->runCommand($this->prompts(mobile: '0599000003'))
            ->assertFailed();

        $this->assertDatabaseCount('um_users', 0);
    }

    public function test_invalid_mobile_and_weak_passwords_are_rejected(): void
    {
        $cases = [
            '0599000001' => ['not-a-mobile', 'secret-pass123', 'secret-pass123'],
            '0599000002' => ['0599000001', 'short1', 'short1'],
            '0599000003' => ['0599000001', 'onlyletters', 'onlyletters'],
            '0599000004' => ['0599000001', '12345678', '12345678'],
            '0599000005' => ['0599000001', 'secret-pass123', 'different-pass123'],
        ];

        foreach ($cases as $mobile => [$inputMobile, $password, $confirmation]) {
            $this->runCommand($this->prompts(mobile: $inputMobile, password: $password, confirmation: $confirmation))
                ->assertFailed();
        }

        $this->assertDatabaseCount('um_users', 0);
    }

    public function test_non_interactive_execution_is_refused(): void
    {
        $this->artisan('sonic:create-admin', ['--no-interaction' => true])
            ->assertFailed();

        $this->assertDatabaseCount('um_users', 0);
    }

    public function test_production_requires_force_interaction_and_explicit_confirmation(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('sonic:create-admin')->assertFailed();
        $this->artisan('sonic:create-admin --force --no-interaction')->assertFailed();
        $this->artisan('sonic:create-admin --force')
            ->expectsConfirmation('Create the first web Admin in production?', 'no')
            ->assertFailed();
        $this->app['env'] = 'staging';
        $this->artisan('sonic:create-admin --force')->assertFailed();
        $this->assertDatabaseCount('um_users', 0);
    }

    public function test_production_rejects_weak_passwords_and_force_never_overrides_first_admin_rule(): void
    {
        $this->app['env'] = 'production';
        foreach (['secret-pass123', 'NoSymbolsHere123', 'Short1!abc'] as $password) {
            $this->runCommand($this->prompts(password: $password), production: true)
                ->doesntExpectOutputToContain($password)
                ->assertFailed();
            $this->assertDatabaseCount('um_users', 0);
        }

        $this->runCommand($this->prompts(password: 'First-Admin!2026'), production: true)
            ->doesntExpectOutputToContain('First-Admin!2026')
            ->assertSuccessful();
        $admin = User::query()->sole();
        $this->assertTrue($admin->hasRole('Admin', 'web'));
        $this->assertTrue(Hash::check('First-Admin!2026', $admin->password));
        $this->assertNotNull($admin->mobile_verified_at);
        $this->artisan('sonic:create-admin --force')->assertFailed();
        $admin->delete();
        $this->artisan('sonic:create-admin --force')->assertFailed();
        $this->assertSame(1, User::withTrashed()->count());
    }
}
