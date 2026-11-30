<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

final class PipelineLines
{
    /**
     * @return list<string>
     */
    public static function of(mixed $script): array
    {
        if (is_string($script)) {
            return array_values(array_filter(array_map(trim(...), explode("\n", $script)), static fn (string $line): bool => $line !== ''));
        }

        $lines = [];

        foreach (is_array($script) ? $script : [] as $item) {
            array_push($lines, ...self::of($item));
        }

        return $lines;
    }

    /**
     * @param list<string> $lines
     * @return list<string>
     */
    public static function violations(string $where, array $lines): array
    {
        $violations = [];
        $downloads = false;
        $checksum = false;

        foreach ($lines as $line) {
            $violations = [...$violations, ...self::inLine($where, $line)];
            $downloads = $downloads || self::downloads($line);
            $checksum = $checksum || str_contains($line, 'sha256sum -c');
        }

        return $downloads && ! $checksum ? [...$violations, $where . ' downloads a tool and checks no checksum (sha256sum -c)'] : $violations;
    }

    /**
     * @return list<string>
     */
    private static function inLine(string $where, string $line): array
    {
        $rules = [
            [preg_match(CiSafetyGuard::PLACEHOLDER, $line) === 1, 'still holds a placeholder'],
            [preg_match('/\|\|\s*(true|:|exit\s+0)\b/', $line) === 1, 'makes a check succeed anyway'],
            [preg_match('/\bcomposer\s+(update|require)\b|\bnpm\s+install\b/', $line) === 1, 'installs something that does not come from the lock file'],
            [preg_match('/\bgit\s+(commit|push|tag)\b/', $line) === 1, 'writes to the repository'],
            [preg_match('/\b(curl|wget)\b.*\|\s*(sudo\s+)?(ba|z|da)?sh\b/', $line) === 1, 'pipes a download into a shell'],
        ];

        return array_values(array_map(static fn (array $rule): string => $where . ' ' . $rule[1] . ': ' . $line, array_filter($rules, static fn (array $rule): bool => $rule[0])));
    }

    private static function downloads(string $line): bool
    {
        return preg_match('/\bcurl\b.*\s(-[A-Za-z]*[oO]\b|--output\b).*https?:\/\//', $line) === 1;
    }
}
