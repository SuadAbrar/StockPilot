<?php

namespace App\Services;

use App\Models\User;
use LogicException;
use Spatie\Permission\Models\Role;

class AdministratorGuard
{
    public const ROLE_NAME = 'Administrator';

    public const GUARD_NAME = 'web';

    public function roleExists(): bool
    {
        return Role::query()
            ->where('name', self::ROLE_NAME)
            ->where('guard_name', self::GUARD_NAME)
            ->exists();
    }

    public function administratorCount(): int
    {
        return User::query()
            ->role(self::ROLE_NAME, self::GUARD_NAME)
            ->count();
    }

    public function isAdministrator(User $user): bool
    {
        return $user->roles()
            ->where('name', self::ROLE_NAME)
            ->where('guard_name', self::GUARD_NAME)
            ->exists();
    }

    public function isLastAdministrator(User $user): bool
    {
        return $this->isAdministrator($user) && $this->administratorCount() === 1;
    }

    public function assertSafeToRemoveOrDeactivate(User $user): void
    {
        if ($this->isLastAdministrator($user)) {
            throw new LogicException('Cannot remove or deactivate the last Administrator account.');
        }
    }
}
