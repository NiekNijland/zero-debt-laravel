<?php

declare(strict_types=1);

namespace Tests\Support\Ci;

use Tests\Support\Architecture\BitbucketPipelineGuard;

final class BitbucketPipelineExamples
{
    public const array DRIVERS = ['CACHE_STORE' => 'database', 'QUEUE_CONNECTION' => 'database', 'DB_CONNECTION' => 'pgsql'];

    public static function pipeline(): string
    {
        return (string) file_get_contents(__DIR__ . '/fixtures/bitbucket-pipelines.yml');
    }

    public static function guard(string $pipelineFile = '', string $checksScript = ''): BitbucketPipelineGuard
    {
        return new BitbucketPipelineGuard($pipelineFile, $checksScript, 'postgres:17', self::DRIVERS);
    }

    public static function violations(string $yaml): string
    {
        return implode("\n", self::guard()->inPipeline($yaml, CiExamples::checks()));
    }

    public static function inStep(string $name, string $from, string $to): string
    {
        return CiExamples::changeAfter(self::pipeline(), 'name: ' . $name . "\n", $from, $to);
    }
}
