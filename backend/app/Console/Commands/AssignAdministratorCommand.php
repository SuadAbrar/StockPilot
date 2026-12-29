<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AdministratorGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class AssignAdministratorCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'stockpilot:assign-admin
                            {email : Email address of an existing user}
                            {--allow-additional : Allow assigning Administrator when another Administrator already exists}';

    /**
     * @var string
     */
    protected $description = 'Assign the Administrator role to an existing StockPilot user';

    public function handle(AdministratorGuard $guard): int
    {
        $email = trim((string) $this->argument('email'));

        if ($email === '') {
            $this->error('An email address is required.');

            return SymfonyCommand::FAILURE;
        }

        if (config('auth.defaults.guard') !== AdministratorGuard::GUARD_NAME) {
            $this->error('The default authentication guard must be [web] before assigning the Administrator role.');

            return SymfonyCommand::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("No existing user was found with email [{$email}]. No account was created.");

            return SymfonyCommand::FAILURE;
        }

        $role = Role::query()
            ->where('name', AdministratorGuard::ROLE_NAME)
            ->where('guard_name', AdministratorGuard::GUARD_NAME)
            ->first();

        if ($role === null) {
            $this->error('The Administrator role for the [web] guard does not exist. Run the RolePermissionSeeder first.');

            return SymfonyCommand::FAILURE;
        }

        if ($guard->isAdministrator($user)) {
            $this->reportAssignment($user, $role, 'already has the Administrator role; no changes were made.');

            return SymfonyCommand::SUCCESS;
        }

        $administratorCount = $guard->administratorCount();

        if ($administratorCount > 0 && ! $this->option('allow-additional')) {
            $this->error("An Administrator already exists ({$administratorCount} total). Use --allow-additional to explicitly assign another Administrator.");

            return SymfonyCommand::FAILURE;
        }

        DB::transaction(function () use ($user, $role): void {
            $user->assignRole($role);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->reportAssignment($user, $role, 'was assigned the Administrator role.');

        return SymfonyCommand::SUCCESS;
    }

    private function reportAssignment(User $user, Role $role, string $message): void
    {
        $user->load(['roles', 'permissions']);

        $this->info("User [{$user->email}] (ID {$user->id}, {$user->name}) {$message}");
        $this->table(
            ['User ID', 'Name', 'Email', 'Role', 'Guard', 'Permissions'],
            [[
                $user->id,
                $user->name,
                $user->email,
                $role->name,
                $role->guard_name,
                $user->getAllPermissions()->count(),
            ]],
        );
    }
}
