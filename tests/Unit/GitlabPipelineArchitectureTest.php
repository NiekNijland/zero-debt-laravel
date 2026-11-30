<?php

declare(strict_types=1);

use Tests\Support\Architecture\GitlabPipelineGuard;
use Tests\Support\Ci\CiExamples;
use Tests\Support\Ci\GitlabPipelineExamples;
use Tests\Support\Narrow;
use Tests\Support\SourceSandbox;

uses()->group('arch');

$guard = static fn (string $pipeline = '', string $checks = ''): GitlabPipelineGuard => GitlabPipelineExamples::guard($pipeline, $checks);

$rule = "    - if: \$CI_PIPELINE_SOURCE =\x3D \"merge_request_event\"\n";
$checksRule = "  rules:\n" . $rule;

dataset('GitLab pipelines that narrow a check or skip a run', [
    'an image on a tag' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), 'image: php:8.4-cli-bookworm@sha256:93a0fed307238c5645ccff9d4b87625bd5b96fdfa987e243dab531fd6140bac8', 'image: php:8.4'), 'the pipeline uses the image `php:8.4`, not pinned by digest'],
    'an image written as a map, on a tag' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), 'image: php:8.4-cli-bookworm@sha256:93a0fed307238c5645ccff9d4b87625bd5b96fdfa987e243dab531fd6140bac8', "image:\n  name: php:8.4"), 'the pipeline uses the image `php:8.4`, not pinned by digest'],
    'no image' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "image: php:8.4-cli-bookworm@sha256:93a0fed307238c5645ccff9d4b87625bd5b96fdfa987e243dab531fd6140bac8\n", ''), 'the pipeline sets no `image`'],
    'a job image on a tag' => [fn (): string => GitlabPipelineExamples::inJob('smoke', "  stage: verify\n", "  stage: verify\n  image: php:8.4\n"), 'job `smoke` uses the image `php:8.4`, not pinned by digest'],
    'a shallow clone' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), 'GIT_DEPTH: "0"', 'GIT_DEPTH: "1"'), 'clones with GIT_DEPTH `1`'],
    'a job without a maximum time' => [fn (): string => GitlabPipelineExamples::inJob('checks-main', "  timeout: 30 minutes\n", ''), 'job `checks-main` has no `timeout` written as `<N> minutes`'],
    'a maximum time that is the default of the host' => [fn (): string => GitlabPipelineExamples::inJob('smoke', 'timeout: 20 minutes', 'timeout: 360 minutes'), 'job `smoke` asks for 360 minutes, above the 120 the guard allows'],
    'no pipeline for a merge request' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), $rule, ''), 'the workflow rules do not start a pipeline for a merge request'],
    'no pipeline for a schedule' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "    - if: \$CI_PIPELINE_SOURCE =\x3D \"schedule\"\n", ''), 'the workflow rules do not start a pipeline for a schedule'],
    'no pipeline for a push to the default branch' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "    - if: \$CI_PIPELINE_SOURCE =\x3D \"push\" && \$CI_COMMIT_BRANCH =\x3D \$CI_DEFAULT_BRANCH\n", ''), 'the workflow rules do not start a pipeline for a push to the default branch'],
    'a path filter on the workflow' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), $rule, $rule . "      changes:\n        - app/**\n"), 'a workflow rule has `changes`, `exists` or `when`'],
    'a part without a matrix entry' => [fn (): string => GitlabPipelineExamples::inJob('checks', 'PART: [gate, static, guards, repo]', 'PART: [gate, static, guards]'), 'the matrix of job `checks` is not exactly PART: [gate, static, guards, repo]'],
    'a matrix with another variable' => [fn (): string => GitlabPipelineExamples::inJob('checks', "      - PART: [gate, static, guards, repo]\n", "      - PART: [gate, static, guards, repo]\n        OTHER: [a]\n"), 'the matrix of job `checks` is not exactly'],
    'no matrix' => [fn (): string => GitlabPipelineExamples::inJob('checks', "  parallel:\n    matrix:\n      - PART: [gate, static, guards, repo]\n", ''), 'the matrix of job `checks` is not exactly'],
    'a checks step that runs one part' => [fn (): string => GitlabPipelineExamples::inJob('checks', 'bash scripts/checks.sh --part $PART', 'bash scripts/checks.sh --part gate'), 'job `checks` does not run `bash scripts/checks.sh --part $PART`'],
    'a filter on the checks job' => [fn (): string => GitlabPipelineExamples::inJob('checks', $checksRule, $checksRule . "      changes:\n        - app/**\n"), 'job `checks` has a rule that is not the single condition on merge_request_event with no filter'],
    'a checks job that can be started by hand' => [fn (): string => GitlabPipelineExamples::inJob('checks', $checksRule, $checksRule . "      when: manual\n"), 'job `checks` is manual, delayed or switched off with `when`'],
    'a checks job that is switched off' => [fn (): string => GitlabPipelineExamples::inJob('checks', "  interruptible: true\n", "  interruptible: true\n  when: never\n"), 'job `checks` is manual, delayed or switched off with `when`'],
    'a checks job that another job can skip' => [fn (): string => GitlabPipelineExamples::inJob('checks', "  interruptible: true\n", "  interruptible: true\n  needs: [smoke]\n"), 'job `checks` waits for other jobs with `needs`'],
    'a checks job that may fail' => [fn (): string => GitlabPipelineExamples::inJob('checks', "  timeout: 30 minutes\n", "  timeout: 30 minutes\n  allow_failure: true\n"), 'job `checks` may fail (`allow_failure`)'],
    'a checks job that starts a child pipeline' => [fn (): string => GitlabPipelineExamples::inJob('checks', "  interruptible: true\n", "  interruptible: true\n  trigger: other/project\n"), 'job `checks` starts a child pipeline with `trigger`'],
    'no base for the ratchets' => [fn (): string => GitlabPipelineExamples::inJob('checks', "    CHECK_BASE: \$CI_MERGE_REQUEST_TARGET_BRANCH_NAME\n", ''), 'job `checks` does not set CHECK_BASE to $CI_MERGE_REQUEST_TARGET_BRANCH_NAME'],
    'a main branch run without the flag' => [fn (): string => GitlabPipelineExamples::inJob('checks-main', '--main --part $PART', '--part $PART'), 'job `checks-main` does not run `bash scripts/checks.sh --main --part $PART`'],
    'no main branch run' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "\nchecks-main:\n", "\nchecks-other:\n"), 'no job `checks-main`'],
    'the tests twice on a merge request' => [fn (): string => GitlabPipelineExamples::inJob('mutation', "    - bash scripts/mutation.sh --changed\n", "    - bash scripts/mutation.sh --changed\n    - composer test:unit\n"), 'the tests run 2 times on a merge_request_event event'],
    'a test job of another condition that runs on every event' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "\nmutation:\n", "\nextra-tests:\n  stage: verify\n  timeout: 5 minutes\n  rules:\n    - if: \$CI_COMMIT_TAG\n  script:\n    - composer test:unit\n\nmutation:\n"), 'the tests run 2 times on a push event'],
    'no test run' => [fn (): string => GitlabPipelineExamples::inJob('backend-tests', "    - composer test:unit\n", "    - composer test:unit --parallel\n"), 'the tests run 0 times on a merge_request_event event'],
    'the mutation tests on a push' => [fn (): string => GitlabPipelineExamples::inJob('mutation', "if: \$CI_PIPELINE_SOURCE =\x3D \"merge_request_event\"", "if: \$CI_PIPELINE_SOURCE !\x3D \"schedule\""), 'job `mutation` runs the mutation tests on the changed files outside a merge request'],
    'the mutation tests on every event' => [fn (): string => GitlabPipelineExamples::inJob('mutation', "  rules:\n    - if: \$CI_PIPELINE_SOURCE =\x3D \"merge_request_event\"\n", ''), 'job `mutation` runs the mutation tests on the changed files outside a merge request'],
    'no mutation tests on the changed files' => [fn (): string => GitlabPipelineExamples::inJob('mutation', 'bash scripts/mutation.sh --changed', 'bash scripts/mutation.sh'), 'no job runs `bash scripts/mutation.sh --changed` on a merge request'],
    'a scheduled job without the mutation run' => [fn (): string => GitlabPipelineExamples::inJob('scheduled', "    - bash scripts/mutation.sh\n", ''), 'the scheduled job does not run `bash scripts/mutation.sh` on a schedule'],
    'a scheduled job that runs on a push' => [fn (): string => GitlabPipelineExamples::inJob('scheduled', "if: \$CI_PIPELINE_SOURCE =\x3D \"schedule\"", "if: \$CI_PIPELINE_SOURCE =\x3D \"push\""), 'the scheduled job does not run `bash scripts/checks.sh --scheduled` on a schedule'],
    'a smoke job on another queue driver' => [fn (): string => GitlabPipelineExamples::inJob('smoke', 'QUEUE_CONNECTION: database', 'QUEUE_CONNECTION: sync'), 'the smoke job does not set QUEUE_CONNECTION to `database`'],
    'a service image that is not the production engine' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), '  - name: postgres:17', '  - name: postgres:16'), 'is not DATABASE_IMAGE `postgres:17`'],
    'a service written as a bare image' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "  - name: postgres:17\n    alias: database\n", '  - postgres:17'), 'gives its service no alias `database`'],
    'a service with another alias' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), '    alias: database', '    alias: db'), 'gives its service no alias `database`'],
    'a service that the job does not reach by its alias' => [fn (): string => GitlabPipelineExamples::inJob('backend-tests', "    DB_HOST: database\n", ''), 'job `backend-tests` does not set DB_HOST to the alias `database` of its service'],
    'a service without a password' => [fn (): string => GitlabPipelineExamples::inJob('backend-tests', "    POSTGRES_PASSWORD: secret\n", ''), 'job `backend-tests` sets no password variable of its engine (POSTGRES_PASSWORD or POSTGRES_HOST_AUTH_METHOD)'],
    'a test run without its database service' => [fn (): string => GitlabPipelineExamples::inJob('backend-tests', "  services: *database-service\n", ''), 'job `backend-tests` runs the tests or the app but has no database service'],
    'a placeholder in a script line' => [fn (): string => GitlabPipelineExamples::inJob('checks', '- composer install --no-interaction --no-progress --prefer-dist', '- <install dependencies from the lock file>'), 'job `checks` still holds a placeholder'],
    'a command that succeeds anyway' => [fn (): string => GitlabPipelineExamples::inJob('checks', 'bash scripts/checks.sh --part $PART', 'bash scripts/checks.sh --part $PART || true'), 'job `checks` makes a check succeed anyway'],
    'an install that does not come from the lock file' => [fn (): string => GitlabPipelineExamples::inJob('checks', '- composer install --no-interaction --no-progress --prefer-dist', '- composer update'), 'job `checks` installs something that does not come from the lock file'],
    'a push to the repository' => [fn (): string => GitlabPipelineExamples::inJob('scheduled', "    - bash scripts/checks.sh --scheduled\n", "    - bash scripts/checks.sh --scheduled\n    - git push origin HEAD\n"), 'job `scheduled` writes to the repository'],
    'a download piped into a shell' => [fn (): string => GitlabPipelineExamples::inJob('scheduled', "    - bash scripts/checks.sh --scheduled\n", "    - bash scripts/checks.sh --scheduled\n    - curl -sSf https://example.test/install.sh | sh\n"), 'job `scheduled` pipes a download into a shell'],
    'a tool downloaded without its checksum' => [fn (): string => CiExamples::change(GitlabPipelineExamples::pipeline(), "  - echo \"59b2c50e10cafa0d8efc19ede9a326d782f096c674a26baf98cf042ce23de890  /usr/local/bin/composer\" | sha256sum -c -\n", ''), 'downloads a tool and checks no checksum'],
]);

it('detects a GitLab pipeline that narrows a check or skips a run', function (Closure $yaml, string $reason): void {
    expect(GitlabPipelineExamples::violations(Narrow::string($yaml())))->toContain($reason);
})->with('GitLab pipelines that narrow a check or skip a run');

it('accepts the pipeline with every rule kept and one with a job template, and reads a rule with no condition as every event', function (): void {
    $template = CiExamples::change(GitlabPipelineExamples::pipeline(), "\nchecks:\n", "\n.template:\n  script: [a]\n\nchecks:\n");
    $open = GitlabPipelineExamples::inJob('mutation', "    - if: \$CI_PIPELINE_SOURCE =\x3D \"merge_request_event\"\n", "    - when: on_success\n");

    expect(GitlabPipelineExamples::violations(GitlabPipelineExamples::pipeline()))->toBe('')
        ->and(GitlabPipelineExamples::violations($template))->toBe('')
        ->and(GitlabPipelineExamples::violations($open))->toContain('job `mutation` runs the mutation tests on the changed files outside a merge request');
});

it('reports a pipeline that is empty or not YAML', function (): void {
    expect(GitlabPipelineExamples::violations("a: [\n"))->toContain('the pipeline holds no job')
        ->and(GitlabPipelineExamples::violations(''))->toContain('the pipeline holds no job');
});

it('reads the pipeline and the checks script from their files, and names a file that is missing', function () use ($guard): void {
    $root = SourceSandbox::create(['.gitlab-ci.yml' => GitlabPipelineExamples::pipeline(), 'scripts/checks.sh' => CiExamples::checks()]);

    try {
        expect($guard($root . '/.gitlab-ci.yml', $root . '/scripts/checks.sh')->violations())->toBe([])
            ->and(implode("\n", $guard($root . '/none.yml', $root . '/scripts/checks.sh')->violations()))->toContain('no pipeline at')
            ->and(implode("\n", $guard($root . '/.gitlab-ci.yml', $root . '/scripts/none.sh')->violations()))->toContain('the checks script')
            ->and(implode("\n", $guard($root . '/.gitlab-ci.yml', $root . '/scripts/checks.sh')->inPipeline(CiExamples::change(GitlabPipelineExamples::pipeline(), 'GIT_DEPTH: "0"', 'GIT_DEPTH: "1"'), CiExamples::checks())))->toContain('GIT_DEPTH');
    } finally {
        SourceSandbox::remove($root);
    }
});

it('keeps the pipeline of the repository as the contract says', function () use ($guard): void {
    $root = dirname(__DIR__, 2);
    $files = array_filter(['ci/gitlab-ci.yml', '.gitlab-ci.yml'], static fn (string $file): bool => is_file($root . '/' . $file));

    foreach ($files as $file) {
        expect($guard($root . '/' . $file, $root . '/scripts/checks.sh')->violations())->toBe([]);
    }

    expect(count($files))->toBeLessThanOrEqual(2);
});
