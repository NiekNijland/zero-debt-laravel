<?php

declare(strict_types=1);

namespace Tests\Support\Unit;

use App\Modules\Localization\Data\PageData;
use App\Modules\Localization\Enums\Locale;
use App\Modules\Localization\Enums\Page;

final readonly class ArchJsonEndpointsBareDataController
{
    public function __invoke(): PageData
    {
        return new PageData(Page::ABOUT, Locale::EN, 'about', 'About', []);
    }
}
