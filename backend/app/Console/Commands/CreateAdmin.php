<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
use Throwable;

class CreateAdmin extends Command
{
    protected $signature = 'sonic:create-admin {--force : Allow interactive first-admin creation in production}';

    protected $description = 'Create the first active, verified web Admin account interactively';

    public function handle(): int
    {
        $production = app()->environment('production');
        if (! app()->environment(['local', 'testing']) && ! ($production && $this->option('force'))) {
            $this->error('Only local and testing are enabled by default. Production requires --force.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Interactive input is required.');

            return self::FAILURE;
        }

        if ($this->adminExists()) {
            $this->error('An Admin user already exists; only the first admin can be created.');

            return self::FAILURE;
        }

        if ($production && ! $this->confirm('Create the first web Admin in production?')) {
            return self::FAILURE;
        }

        $fullName = trim((string) $this->ask('Full name'));
        $mobile = trim((string) $this->ask('Mobile number'));
        $password = (string) $this->secret('Password', false);
        $confirmation = (string) $this->secret('Confirm password', false);

        $validator = Validator::make([
            'full_name' => $fullName,
            'mobile_no' => $mobile,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'full_name' => ['required', 'string', 'max:255'],
            'mobile_no' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9]{7,15}$/',
                'unique:um_users,mobile_no',
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                'regex:/[A-Za-z]/',
                'regex:/[0-9]/',
                $production ? Password::min(12)->mixedCase()->numbers()->symbols() : 'min:8',
            ],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        try {
            $created = Cache::lock('sonic:create-admin', 30)->block(5, function () use ($fullName, $mobile, $password): bool {
                return DB::transaction(function () use ($fullName, $mobile, $password): bool {
                    // Serialize even across hosts without a shared cache, before reading any admins.
                    $role = Role::query()->where('name', 'Admin')->where('guard_name', 'web')->lockForUpdate()->first();
                    $statusId = DB::table('um_users_status')->where('code', 'active')->lockForUpdate()->value('id');
                    if ($role === null || $statusId === null) {
                        $this->error('Required seed data (active status or web Admin role) is missing.');

                        return false;
                    }

                    if ($this->adminExists()) {
                        $this->error('An Admin user already exists; only the first admin can be created.');

                        return false;
                    }

                    $user = new User;
                    $user->forceFill([
                        'full_name' => $fullName,
                        'mobile_no' => $mobile,
                        'password' => Hash::make($password),
                        'status_id' => $statusId,
                        'mobile_verified_at' => now(),
                    ])->save();

                    $user->syncRoles([$role]);

                    return true;
                });
            });
        } catch (LockTimeoutException) {
            $this->error('Could not acquire the admin creation lock; another invocation may be running.');

            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Failed to create admin. Check the database and lock configuration.');

            return self::FAILURE;
        }

        if (! $created) {
            return self::FAILURE;
        }

        $this->info('Admin user created successfully.');

        return self::SUCCESS;
    }

    private function adminExists(): bool
    {
        return User::withTrashed()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Admin')->where('guard_name', 'web'))
            ->exists();
    }
}
