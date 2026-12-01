<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\AuthManager;

class GuestMiddleware
{
    public function __construct(private AuthManager $auth)
    {
    }

    public function handle(callable $next): mixed
    {
        if ($this->auth->isAuthenticated()) {
            header('Location: dashboard.php?m=profile');
            exit;
        }

        return $next();
    }
}
