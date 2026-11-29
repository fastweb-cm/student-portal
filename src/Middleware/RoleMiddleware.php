<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\AuthManager;

class RoleMiddleware
{
    /**
     * @param string[] $allowedRoles
     */
    public function __construct(
        private AuthManager $auth,
        private array $allowedRoles,
        private string $loginUrl = 'index.php'
    ) {
    }

    public function handle(callable $next): mixed
    {
        if (!$this->auth->hasRole($this->allowedRoles)) {
            $msg = urlencode('Unauthorized access for your account role.');
            header("Location: {$this->loginUrl}?emsg={$msg}");
            exit;
        }

        return $next();
    }
}
