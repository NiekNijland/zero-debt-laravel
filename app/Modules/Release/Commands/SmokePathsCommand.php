<?php

declare(strict_types=1);

namespace App\Modules\Release\Commands;

use App\Modules\Localization\Enums\Locale;
use App\Modules\Localization\Enums\Page;
use App\Modules\Localization\Services\PageService;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Routing\Router;
use Illuminate\Routing\ViewController;
use Illuminate\Support\ServiceProvider;
use Inertia\Controller as InertiaController;
use ReflectionClass;
use ReflectionFunction;

#[Description('Print the paths a deploy requests on a new release before it takes traffic')]
#[Signature('app:smoke-paths')]
final class SmokePathsCommand extends Command
{
    private const string PAGE_ROUTE = 'pages.show';

    private const array SHORTCUTS = [ViewController::class, RedirectController::class, InertiaController::class];

    public function handle(Router $router, PageService $pages): int
    {
        $paths = [];
        $unknown = [];

        foreach ($router->getRoutes()->getRoutes() as $route) {
            if (! $this->isReadOfTheApplication($route)) {
                continue;
            }

            $uri = (string) preg_replace('#/?\{[^}]+\?\}#', '', $route->uri());

            if (! str_contains($uri, '{')) {
                $paths[] = '/' . mb_ltrim($uri, '/');
            } elseif ($route->getName() !== self::PAGE_ROUTE && ! $this->needsAuthentication($router, $route)) {
                $unknown[] = $route->uri();
            }
        }

        foreach (Page::cases() as $page) {
            array_push($paths, ...array_values($pages->data($page, Locale::EN)->urls));
        }

        if ($unknown !== []) {
            $this->components->error('No path is known for these public routes, so a release would not be asked for them: ' . implode(', ', $unknown));

            return self::FAILURE;
        }

        foreach (array_unique($paths) as $path) {
            $this->line($path);
        }

        return self::SUCCESS;
    }

    private function isReadOfTheApplication(RoutingRoute $route): bool
    {
        if (! in_array('GET', $route->methods(), true) || $route->isFallback) {
            return false;
        }

        $controller = $route->getControllerClass();

        if ($controller !== null) {
            return in_array(mb_ltrim($controller, '\\'), self::SHORTCUTS, true) || class_exists($controller) && ! $this->isOfAPackage(new ReflectionClass($controller));
        }

        $uses = $route->getAction('uses');

        if ($uses instanceof Closure) {
            $function = new ReflectionFunction($uses);

            return ! $this->isInVendor((string) $function->getFileName());
        }

        return is_string($uses) && ! $this->isDeclaredByAProvider($uses);
    }

    /**
     * @param string $cached the serialized closure of a cached route, which names its scope and no file
     */
    private function isDeclaredByAProvider(string $cached): bool
    {
        $scope = preg_match('/s:5:"scope";s:\d+:"(?<scope>[^"]+)"/', $cached, $found) === 1 ? $found['scope'] : null;

        return $scope !== null && class_exists($scope) && is_subclass_of($scope, ServiceProvider::class)
            && $this->isOfAPackage(new ReflectionClass($scope));
    }

    /**
     * @param ReflectionClass<object> $class
     */
    private function isOfAPackage(ReflectionClass $class): bool
    {
        return $this->isInVendor((string) $class->getFileName());
    }

    private function isInVendor(string $file): bool
    {
        return str_starts_with($file, $this->laravel->basePath('vendor') . DIRECTORY_SEPARATOR);
    }

    private function needsAuthentication(Router $router, RoutingRoute $route): bool
    {
        return array_any(
            $router->gatherRouteMiddleware($route),
            static fn (mixed $middleware): bool => is_string($middleware) && explode(':', $middleware)[0] === Authenticate::class,
        );
    }
}
