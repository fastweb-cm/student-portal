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
            $role = (string) ($_SESSION['role'] ?? 'Admin');
            $target = match ($role) {
                'Student' => 'students/studenthome.php',
                'Teacher' => 'teacher.home.php',
                default => 'admin.home.php',
            }; // one target after legacy version refined
            header("Location: {$target}");
            exit;
        }

        return $next();
    }
}
