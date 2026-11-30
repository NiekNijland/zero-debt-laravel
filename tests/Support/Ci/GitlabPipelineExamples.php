<?php

declare(strict_types=1);

namespace Tests\Support\Ci;

use Tests\Support\Architecture\GitlabPipelineGuard;

final class GitlabPipelineExamples
{
    public const array DRIVERS = ['CACHE_STORE' => 'database', 'QUEUE_CONNECTION' => 'database', 'DB_CONNECTION' => 'pgsql'];

    public static function pipeline(): string
    {
        return (string) file_get_contents(__DIR__ . '/fixtures/gitlab-ci.yml');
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
