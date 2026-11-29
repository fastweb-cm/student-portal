<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\AuthManager;

class PermissionMiddleware
{
    /**
     * @param string|string[] $permissions Single permission or list (passes if user has any)
     */
    public function __construct(
        private AuthManager $auth,
        private string|array $permissions,
        private string $redirectUrl = 'dashboard.php'
    ) {
    }

    public function handle(callable $next): mixed
    {
        $gate = $this->auth->gate();
        $required = is_array($this->permissions) ? $this->permissions : [$this->permissions];

        if (!$gate->canAny(...$required)) {
            $msg = urlencode('You do not have permission to access that feature.');
            header("Location: {$this->redirectUrl}?emsg={$msg}");
            exit;
        }

        return $next();
    }
}
