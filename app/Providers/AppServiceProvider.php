<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Ssr\HttpGateway;
use Inertia\Ssr\SsrException;
use Inertia\Ssr\SsrRenderFailed;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict();

        if ($this->app->isProduction()) {
            Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
                report(new LazyLoadingViolationException($model, $relation));
            });
        }

        DB::prohibitDestructiveCommands($this->app->isProduction());
        URL::forceHttps($this->app->isProduction());
        Date::use(CarbonImmutable::class);
        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(12)->mixedCase()->numbers()->uncompromised()
            : Password::min(12)->mixedCase()->numbers());
        $this->limitServerRendering();
    }

    private function limitServerRendering(): void
    {
        $this->app->make(HttpGateway::class)->configureRequestUsing(
            static fn (PendingRequest $request): PendingRequest => $request->connectTimeout(Config::integer('inertia.ssr.connect_timeout')),
        );
        Event::listen(SsrRenderFailed::class, static function (SsrRenderFailed $event): void {
            report(SsrException::fromEvent($event));
        });
    }
}
