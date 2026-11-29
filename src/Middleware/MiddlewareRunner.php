<?php

declare(strict_types=1);

namespace App\Middleware;

class MiddlewareRunner
{
    /**
     * @param array<int, object> $middlewares Each must implement handle(callable $next): mixed
     */
    public function run(array $middlewares, callable $destination): mixed
    {
        $pipeline = $destination;

        foreach (array_reverse($middlewares) as $middleware) {
            $next = $pipeline;
            $pipeline = static fn () => $middleware->handle($next);
        }

        return $pipeline();
    }
}
