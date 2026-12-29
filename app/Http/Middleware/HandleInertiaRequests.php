<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\FrontendTranslations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Middleware;
use Override;

final class HandleInertiaRequests extends Middleware
{
    #[Override]
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'locale' => App::getLocale(),
            'translations' => FrontendTranslations::forLocale(App::getLocale()),
        ];
    }
}
