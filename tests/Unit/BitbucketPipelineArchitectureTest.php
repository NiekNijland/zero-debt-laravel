<?php

declare(strict_types=1);

use Tests\Support\Architecture\BitbucketPipelineGuard;
use Tests\Support\Ci\BitbucketPipelineExamples;
use Tests\Support\Ci\CiExamples;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$guard = static fn (string $pipeline = '', string $checks = ''): BitbucketPipelineGuard => BitbucketPipelineExamples::guard($pipeline, $checks);

$step = '              ';
$script = '                - ';
$base = $script . "export CHECK_BASE=\"\$BITBUCKET_PR_DESTINATION_BRANCH\"\n";
$wait = "for i in \$(seq 1 30); do (echo > /dev/tcp/127.0.0.1/5432) 2> /dev/null && break; sleep 2; done\n                  (echo > /dev/tcp/127.0.0.1/5432) 2> /dev/null";
$digest = 'image: php:8.4-cli-bookworm@sha256:93a0fed307238c5645ccff9d4b87625bd5b96fdfa987e243dab531fd6140bac8';
$sched = '            - ';
$mutation = $script . "bash scripts/mutation.sh --changed\n";
$mainTests = static fn (string $from, string $to): string => CiExamples::changeAfter(BitbucketPipelineExamples::pipeline(), "name: Checks repo on the main branch\n", $from, $to);

dataset('Bitbucket pipelines that narrow a check or skip a run', [
    'an image on a tag' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), $digest, 'image: php:8.4'), 'the pipeline uses the image `php:8.4`, not pinned by digest'],
    'no image' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), $digest . "\n", ''), 'the pipeline sets no `image`'],
    'a shallow clone' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), 'depth: full', 'depth: 50'), 'does not clone with `depth: full`'],
    'a service image that is not the production engine' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), '      image: postgres:17', '      image: postgres:16'), 'the service `database` is not DATABASE_IMAGE `postgres:17`'],
    'a service without a password' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), "        POSTGRES_PASSWORD: secret\n", ''), 'the service `database` sets no password variable of its engine'],
    'a step without a maximum time' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', $step . "max-time: 30\n", ''), 'step `Checks gate` has no integer `max-time`'],
    'a maximum time that is the default of the host' => [fn (): string => BitbucketPipelineExamples::inStep('Smoke', 'max-time: 20', 'max-time: 360'), 'step `Smoke` asks for 360 minutes, above the 120 the guard allows'],
    'a step image on a tag' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', "max-time: 30\n", "max-time: 30\n" . $step . "image: php:8.4\n"), 'step `Checks gate` uses the image `php:8.4`, not pinned by digest'],
    'a manual step' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', "max-time: 30\n", "max-time: 30\n" . $step . "trigger: manual\n"), 'step `Checks gate` is a manual trigger'],
    'a step with a condition' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', "max-time: 30\n", "max-time: 30\n" . $step . "condition:\n" . $step . "  changesets:\n" . $step . "    includePaths: ['app/**']\n"), 'step `Checks gate` has a `condition`'],
    'a part that runs twice and one that does not run' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), 'bash scripts/checks.sh --part static', 'bash scripts/checks.sh --part gate'), 'the steps of a pull request run part `static` 0 times'],
    'a pull request pattern that skips the pipeline' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), "    '**':\n", "    'feature/*':\n"), 'the pipelines of `pull-requests` are not the single pattern `**`'],
    'a checks step with no base for the ratchets' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', $base, ''), 'step `Checks gate` does not run `export CHECK_BASE="$BITBUCKET_PR_DESTINATION_BRANCH"`'],
    'a head that the pipeline does not check out' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', $base, $base . $script . "export CHECK_HEAD=\"\$BITBUCKET_COMMIT\"\n"), 'step `Checks gate` sets CHECK_HEAD'],
    'the tests twice on a pull request' => [fn (): string => BitbucketPipelineExamples::inStep('Mutation tests', $mutation, $mutation . $script . "composer test:unit\n"), 'the steps of a pull request run the tests 2 times'],
    'no test run on the main branch' => [fn (): string => $mainTests('composer test:unit', 'composer test:unit --parallel'), 'the steps of the branch main run the tests 0 times'],
    'no mutation tests on the changed files in a pull request' => [fn (): string => BitbucketPipelineExamples::inStep('Mutation tests', 'bash scripts/mutation.sh --changed', 'bash scripts/mutation.sh'), 'no step runs `bash scripts/mutation.sh --changed` on a pull request'],
    'the mutation tests on the changed files on the main branch' => [fn (): string => $mainTests('composer test:unit', "composer test:unit\n" . $script . 'bash scripts/mutation.sh --changed'), 'a step of the branch main runs the mutation tests on the changed files'],
    'a part of the main branch that does not run' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), '--main --part guards', '--main --part gate'), 'the steps of the branch main run part `guards` 0 times'],
    'a deploying branch with no pipeline' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), "    main:\n", "    develop:\n"), 'no pipeline of `branches` covers the deploying branch main'],
    'no smoke step on a pull request' => [fn (): string => BitbucketPipelineExamples::inStep('Smoke', 'Smoke', 'Smoke test'), 'no step `Smoke` runs on a pull request'],
    'a smoke step on another queue driver' => [fn (): string => BitbucketPipelineExamples::inStep('Smoke', 'QUEUE_CONNECTION=database', 'QUEUE_CONNECTION=sync'), 'the smoke step of a pull request does not set QUEUE_CONNECTION to `database`'],
    'a smoke step that reaches the database by another host' => [fn (): string => BitbucketPipelineExamples::inStep('Smoke', 'DB_HOST=127.0.0.1', 'DB_HOST=database'), 'the smoke step of a pull request does not set DB_HOST to `127.0.0.1`'],
    'a scheduled pipeline without the dashboard' => [fn (): string => BitbucketPipelineExamples::inStep('Scheduled', $sched . "bash scripts/checks.sh --scheduled\n", ''), 'the custom pipeline `scheduled` does not run `bash scripts/checks.sh --scheduled`'],
    'a test run without its database service' => [fn (): string => BitbucketPipelineExamples::inStep('Backend tests', $step . "services:\n                - database\n", ''), 'step `Backend tests` runs the checks or the tests but has no `database` service'],
    'a database service that the step does not wait for' => [fn (): string => BitbucketPipelineExamples::inStep('Backend tests', $wait, 'sleep 10'), 'step `Backend tests` has the `database` service but does not wait for its port'],
    'a default pipeline that no guard line covers' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), "\n  branches:\n", "\n  default:\n    - step:\n        name: Default\n        script:\n          - echo hi\n  branches:\n"), 'step `Default` has no integer `max-time`'],
    'a placeholder in a script line' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', 'composer install --no-interaction --no-progress --prefer-dist', '<install dependencies from the lock file>'), 'step `Checks gate` still holds a placeholder'],
    'a command that succeeds anyway' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', 'bash scripts/checks.sh --part gate', 'bash scripts/checks.sh --part gate || true'), 'step `Checks gate` makes a check succeed anyway'],
    'an install that does not come from the lock file' => [fn (): string => BitbucketPipelineExamples::inStep('Checks gate', 'composer install --no-interaction --no-progress --prefer-dist', 'composer update'), 'step `Checks gate` installs something that does not come from the lock file'],
    'a push to the repository' => [fn (): string => BitbucketPipelineExamples::inStep('Scheduled', $sched . "bash scripts/checks.sh --scheduled\n", $sched . "bash scripts/checks.sh --scheduled\n" . $sched . "git push origin HEAD\n"), 'step `Scheduled` writes to the repository'],
    'a download piped into a shell' => [fn (): string => BitbucketPipelineExamples::inStep('Scheduled', $sched . "bash scripts/checks.sh --scheduled\n", $sched . "bash scripts/checks.sh --scheduled\n" . $sched . "curl -sSf https://example.test/install.sh | sh\n"), 'step `Scheduled` pipes a download into a shell'],
    'a tool downloaded without its checksum' => [fn (): string => CiExamples::change(BitbucketPipelineExamples::pipeline(), "                  echo \"59b2c50e10cafa0d8efc19ede9a326d782f096c674a26baf98cf042ce23de890  /usr/local/bin/composer\" | sha256sum -c -\n", ''), 'downloads a tool and checks no checksum'],
]);

it('detects a Bitbucket pipeline that narrows a check or skips a run', function (Closure $yaml, string $reason): void {
    expect(BitbucketPipelineExamples::violations(Narrow::string($yaml())))->toContain($reason);
})->with('Bitbucket pipelines that narrow a check or skip a run');

it('accepts the pipeline with every rule kept, a branch listed in a group, and a parallel block written with steps', function (): void {
    $grouped = CiExamples::change(BitbucketPipelineExamples::pipeline(), "    main:\n", "    '{develop, main}':\n");
    $steps = "pipelines:\n  custom:\n    scheduled:\n      - parallel:\n          steps:\n            - step:\n                name: One\n                script:\n                  - echo hi\n";

    expect(BitbucketPipelineExamples::violations(BitbucketPipelineExamples::pipeline()))->toBe('')
        ->and(BitbucketPipelineExamples::violations($grouped))->toBe('')
        ->and(BitbucketPipelineExamples::violations($steps))->toContain('step `One` has no integer `max-time`');
});

it('reports a pipeline that is empty or not YAML', function (): void {
    expect(BitbucketPipelineExamples::violations("a: [\n"))->toContain('the pipeline holds no `pipelines`')
        ->and(BitbucketPipelineExamples::violations(''))->toContain('the pipeline holds no `pipelines`');
});

it('reads the pipeline and the checks script from their files, and names a file that is missing', function () use ($guard): void {
    $root = SourceSandbox::create(['bitbucket-pipelines.yml' => BitbucketPipelineExamples::pipeline(), 'scripts/checks.sh' => CiExamples::checks()]);

    try {
        expect($guard($root . '/bitbucket-pipelines.yml', $root . '/scripts/checks.sh')->violations())->toBe([])
            ->and(implode("\n", $guard($root . '/none.yml', $root . '/scripts/checks.sh')->violations()))->toContain('no pipeline at')
            ->and(implode("\n", $guard($root . '/bitbucket-pipelines.yml', $root . '/scripts/none.sh')->violations()))->toContain('the checks script');
    } finally {
        SourceSandbox::remove($root);
    }
});

it('keeps the pipeline of the repository as the contract says', function () use ($guard): void {
    $root = dirname(__DIR__, 2);
    $files = array_filter(['ci/bitbucket-pipelines.yml', 'bitbucket-pipelines.yml'], static fn (string $file): bool => is_file($root . '/' . $file));

    foreach ($files as $file) {
        expect($guard($root . '/' . $file, $root . '/scripts/checks.sh')->violations())->toBe([]);
    }

    expect(count($files))->toBeLessThanOrEqual(2);
});
