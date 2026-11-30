<?php

declare(strict_types=1);

namespace App\Modules\Localization\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum Page: string
{
    case ABOUT = 'about';
}
