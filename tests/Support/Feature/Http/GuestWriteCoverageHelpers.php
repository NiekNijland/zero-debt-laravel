<?php

declare(strict_types=1);

namespace Tests\Support\Feature\Http;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Routing\Route as RoutingRoute;
use Tests\Support\ApplicationRoutes;

final class GuestWriteCoverageHelpers
{
    private const array READ_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * @param list<RoutingRoute> $routes
     * @param list<string> $openToGuests the mutating routes a guest may call, by route name or URI
     * @return list<string>
     */
    public static function problems(array $routes, array $openToGuests): array
    {
        $problems = [];
        $open = [];

        foreach ($routes as $route) {
            if (! self::isGuestWrite($route)) {
                continue;
            }

            $identifier = ApplicationRoutes::identifier($route);
            $open[] = $identifier;

            if (! in_array($identifier, $openToGuests, true)) {
                $problems[] = implode('|', $route->methods()) . ' ' . $identifier . ' changes state and is open to guests: put it behind auth, or add it to the list of routes open to guests';
            }
        }

        foreach (array_diff($openToGuests, $open) as $stale) {
            $problems[] = $stale . ' is on the list of routes open to guests and no such route is open: remove the entry';
        }

        return $problems;
    }

    private static function isGuestWrite(RoutingRoute $route): bool
    {
        return array_diff($route->methods(), self::READ_METHODS) !== []
            && ! array_any(ApplicationRoutes::middleware($route), static fn (string $middleware): bool => explode(':', $middleware)[0] === Authenticate::class);
    }
}
