<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RoutingRoute;
use Tests\Support\ApplicationRoutes;
use Tests\Support\Feature\Http\GuestWriteCoverageHelpers;

$route = static fn (string $method, string ...$middleware): RoutingRoute => ApplicationRoutes::forAction([$method], 'contact', static fn (): string => '')->middleware($middleware);

it('lists every route of the application that changes state and is open to guests', function (): void {
    expect(GuestWriteCoverageHelpers::problems(ApplicationRoutes::all(), []))->toBe([]);
});

it('reports a mutating route that a guest can call and that is not listed', function (string $method) use ($route): void {
    expect(GuestWriteCoverageHelpers::problems([$route($method, 'throttle:write')], []))
        ->toBe([$method . ' contact changes state and is open to guests: put it behind auth, or add it to the list of routes open to guests']);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);

it('reports a listed route that is gone or no longer open', function () use ($route): void {
    expect(GuestWriteCoverageHelpers::problems([$route('POST', 'auth:sanctum')], ['contact']))
        ->toBe(['contact is on the list of routes open to guests and no such route is open: remove the entry']);
});

it('accepts a read, a route behind auth and a listed route', function () use ($route): void {
    expect(GuestWriteCoverageHelpers::problems([$route('GET'), $route('POST', 'auth'), $route('DELETE', 'auth:sanctum')], []))->toBe([])
        ->and(GuestWriteCoverageHelpers::problems([$route('POST')], ['contact']))->toBe([]);
});
