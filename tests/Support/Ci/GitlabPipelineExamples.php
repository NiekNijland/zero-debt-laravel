<?php

declare(strict_types=1);

namespace Tests\Support\Ci;

use Tests\Support\Architecture\GitlabPipelineGuard;

final class GitlabPipelineExamples
{
    public const array DRIVERS = ['CACHE_STORE' => 'database', 'QUEUE_CONNECTION' => 'database', 'DB_CONNECTION' => 'pgsql'];

    public static function pipeline(): string
    {
        return CiExamples::fixtureWithOperators('gitlab-ci.yml');
    }

    public static function condition(string $event, bool $equal = true): string
    {
        return '$CI_PIPELINE_SOURCE ' . ($equal ? str_repeat('=', 2) : '!' . '=') . ' "' . $event . '"';
    }

    public static function rule(string $event): string
    {
        return '    - if: ' . self::condition($event) . "\n";
    }

    public static function pushRule(): string
    {
        return '    - if: ' . self::condition('push') . ' && $CI_COMMIT_BRANCH ' . str_repeat('=', 2) . " \$CI_DEFAULT_BRANCH\n";
    }

    public static function guard(string $pipelineFile = '', string $checksScript = ''): GitlabPipelineGuard
    {
        return new GitlabPipelineGuard($pipelineFile, $checksScript, 'postgres:17', self::DRIVERS);
    }

    public static function violations(string $yaml): string
    {
        return implode("\n", self::guard()->inPipeline($yaml, CiExamples::checks()));
    }

    public static function inJob(string $job, string $from, string $to): string
    {
        return CiExamples::changeAfter(self::pipeline(), "\n" . $job . ":\n", $from, $to);
    }
}
