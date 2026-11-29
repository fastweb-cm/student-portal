<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\AuthManager;

class AuthMiddleware
{
    public function __construct(
        private AuthManager $auth,
        private string $loginUrl = 'index.php'
    ) {
    }

    public function handle(callable $next): mixed
    {
        if (!$this->auth->isAuthenticated()) {
            $msg = urlencode('Your Session may have Expired. Login please!!');
            header("Location: {$this->loginUrl}?emsg={$msg}");
            exit;
        }

        return $next();
    }
}
