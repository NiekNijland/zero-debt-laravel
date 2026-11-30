<?php

declare(strict_types=1);

namespace App\Modules\Localization\Data;

use App\Modules\Localization\Enums\Locale;
use App\Modules\Localization\Enums\Page;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class PageData extends Data
{
    /**
     * @param array<string, string> $urls the url of the page in every locale, by locale
     */
    public function __construct(
        public readonly Page $page,
        public readonly Locale $locale,
        public readonly string $slug,
        public readonly string $title,
        public readonly array $urls,
    ) {
    }
}
