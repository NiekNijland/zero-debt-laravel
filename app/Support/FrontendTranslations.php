<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

final class FrontendTranslations
{
    public const string GROUP = 'ui';

    /**
     * @return array<string, string>
     */
    public static function forLocale(string $locale): array
    {
        $lines = Lang::get(self::GROUP, [], $locale);
        $texts = [];

        foreach (Arr::dot(is_array($lines) ? $lines : [], self::GROUP . '.') as $key => $text) {
            $texts[(string) $key] = is_string($text) ? $text : '';
        }

        return $texts;
    }
}
