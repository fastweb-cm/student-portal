<?php

declare(strict_types=1);

namespace App\Auth;

class PermissionGate
{
    /**
     * @param string[] $permissions
     */
    public function __construct(
        private string $role,
        private array $permissions = []
    ) {
    }

    public function role(): string
    {
        return $this->role;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function can(string $permission): bool
    {
        if ($this->role === 'Super Admin') {
            return true;
        }

        return in_array($permission, $this->permissions, true);
    }

    public function canAny(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }

        return false;
    }

    public function authorize(string $permission): void
    {
        if (!$this->can($permission)) {
            http_response_code(403);
            exit('403 Forbidden — You do not have permission to perform this action.');
        }
    }
}
