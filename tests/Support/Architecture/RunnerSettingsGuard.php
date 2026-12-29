<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use RuntimeException;

final readonly class RunnerSettingsGuard
{
    private const string STRINGS_AND_COMMENTS = '~("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|`(?:\\\\.|[^`\\\\])*`)|//[^\n]*|/\*.*?\*/~s';

    /**
     * @param list<string> $settings each written as `name: value` on its own line
     */
    public function __construct(private array $settings)
    {
    }

    /**
     * @return list<string>
     */
    public function violations(string $file): array
    {
        $source = is_file($file) ? file_get_contents($file) : false;
        throw_if($source === false, RuntimeException::class, 'no config at ' . $file . ': a guard over a missing file would pass');

        return $this->inSource($source);
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        $code = (string) preg_replace(self::STRINGS_AND_COMMENTS, '$1', $source);

        return array_values(array_map(
            static fn (string $setting): string => 'the runner config does not set ' . $setting . ' on a line of its own, outside a comment',
            array_filter($this->settings, static fn (string $setting): bool => preg_match('/^\s*' . preg_quote($setting, '/') . '\s*,?\s*$/m', $code) !== 1),
        ));
    }
}
