<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

final readonly class GitlabPipelineGuard
{
    public const array RULES = ['gitlab-pipeline'];

    private const array RESERVED = ['image', 'variables', 'workflow', 'stages', 'default', 'include', 'cache', 'before_script', 'after_script', 'services', 'spec'];

    private const array EVENTS = ['merge_request_event', 'push', 'schedule'];

    /**
     * @param string $pipelineFile the pipeline file the guard reads
     * @param string $checksScript the project's checks script, whose PARTS table names the parts
     * @param string $databaseImage DATABASE_IMAGE of scripts/kit-config.sh, compared as written
     * @param array<string, string> $smokeDrivers the production drivers the smoke job sets
     * @param string $backendTestCommand the command of the test run, which runs once per trigger
     * @param int $maxTimeoutMinutes the longest `timeout` a job may ask for
     */
    public function __construct(
        private string $pipelineFile,
        private string $checksScript,
        private string $databaseImage,
        private array $smokeDrivers,
        private string $backendTestCommand = 'composer test:unit',
        private int $maxTimeoutMinutes = 120,
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        if (! is_file($this->pipelineFile)) {
            return ['no pipeline at ' . $this->pipelineFile . ': copy ci/gitlab-ci.yml to .gitlab-ci.yml'];
        }

        if (! is_file($this->checksScript)) {
            return ['the checks script ' . $this->checksScript . ' does not exist: the parts of the checks job are read from it'];
        }

        return $this->inPipeline((string) file_get_contents($this->pipelineFile), (string) file_get_contents($this->checksScript));
    }

    /**
     * @return list<string>
     */
    public function inPipeline(string $yaml, string $checksText): array
    {
        $pipeline = YamlNode::parse($yaml);
        $jobs = $this->jobs($pipeline);

        if ($jobs === []) {
            return ['the pipeline holds no job: it is empty or not YAML'];
        }

        $parts = ChecksParts::of($checksText);
        $violations = [...$this->inPipelineFile($pipeline), ...$this->inChecks($jobs, $parts), ...$this->inRuns($jobs)];

        foreach ($jobs as $name => $job) {
            $violations = [...$violations, ...$this->inJob($name, $job, $pipeline)];
        }

        return array_values(array_unique($violations));
    }

    /**
     * @param array<string, mixed> $pipeline
     * @return array<string, array<string, mixed>>
     */
    private function jobs(array $pipeline): array
    {
        $jobs = [];

        foreach ($pipeline as $name => $job) {
            if (! in_array($name, self::RESERVED, true) && ! str_starts_with($name, '.') && is_array($job)) {
                $jobs[$name] = YamlNode::map($job);
            }
        }

        return $jobs;
    }

    /**
     * @param array<string, mixed> $pipeline
     * @return list<string>
     */
    private function inPipelineFile(array $pipeline): array
    {
        $violations = $this->pinned('the pipeline', $pipeline['image'] ?? null, true);
        $rules = array_map(YamlNode::map(...), YamlNode::items(YamlNode::at($pipeline, 'workflow', 'rules')));
        $conditions = array_map(static fn (array $rule): string => YamlNode::text($rule['if'] ?? ''), $rules);

        foreach ([['merge_request_event', 'a merge request'], ['"schedule"', 'a schedule'], ['$CI_DEFAULT_BRANCH', 'a push to the default branch']] as [$needle, $what]) {
            if (! array_any($conditions, static fn (string $condition): bool => str_contains($condition, $needle))) {
                $violations[] = 'the workflow rules do not start a pipeline for ' . $what;
            }
        }

        foreach ($rules as $rule) {
            if (array_intersect(['changes', 'exists', 'when'], array_keys($rule)) !== []) {
                $violations[] = 'a workflow rule has `changes`, `exists` or `when`: it can skip a pipeline';
            }
        }

        return $violations;
    }

    /**
     * @param array<string, array<string, mixed>> $jobs
     * @param list<string> $parts
     * @return list<string>
     */
    private function inChecks(array $jobs, array $parts): array
    {
        $violations = [];

        foreach (['checks' => ['bash scripts/checks.sh --part $PART', 'merge_request_event'], 'checks-main' => ['bash scripts/checks.sh --main --part $PART', '$CI_DEFAULT_BRANCH']] as $name => [$line, $trigger]) {
            $job = $jobs[$name] ?? null;

            if ($job === null) {
                $violations[] = 'no job `' . $name . '`: the parts of the checks script do not run';

                continue;
            }

            $matrix = array_map(YamlNode::map(...), YamlNode::items(YamlNode::at($job, 'parallel', 'matrix')));
            $first = $matrix[0] ?? [];
            $listed = array_map(YamlNode::text(...), YamlNode::items($first['PART'] ?? null));

            if (count($matrix) !== 1 || array_keys($first) !== ['PART'] || $listed !== $parts) {
                $violations[] = 'the matrix of job `' . $name . '` is not exactly PART: [' . implode(', ', $parts) . ']';
            }

            if (! in_array($line, PipelineLines::of($job['script'] ?? null), true)) {
                $violations[] = 'job `' . $name . '` does not run `' . $line . '`';
            }

            $rules = array_map(YamlNode::map(...), YamlNode::items($job['rules'] ?? null));
            $rule = $rules[0] ?? [];

            if (count($rules) !== 1 || array_keys($rule) !== ['if'] || ! str_contains(YamlNode::text($rule['if']), $trigger)) {
                $violations[] = 'job `' . $name . '` has a rule that is not the single condition on ' . $trigger . ' with no filter';
            }

            if (array_key_exists('needs', $job)) {
                $violations[] = 'job `' . $name . '` waits for other jobs with `needs`: another job can skip it';
            }
        }

        if (YamlNode::text(YamlNode::at($jobs['checks'] ?? [], 'variables', 'CHECK_BASE')) !== '$CI_MERGE_REQUEST_TARGET_BRANCH_NAME') {
            $violations[] = 'job `checks` does not set CHECK_BASE to $CI_MERGE_REQUEST_TARGET_BRANCH_NAME';
        }

        return $violations;
    }

    /**
     * @param array<string, array<string, mixed>> $jobs
     * @return list<string>
     */
    private function inRuns(array $jobs): array
    {
        $violations = [];
        $runs = fn (string $line): array => array_keys(array_filter($jobs, fn (array $job): bool => in_array($line, PipelineLines::of($job['script'] ?? null), true)));

        foreach (['merge_request_event', 'push'] as $event) {
            $count = count(array_filter($runs($this->backendTestCommand), fn (string $name): bool => $this->runsOn($jobs[$name], $event)));

            if ($count !== 1) {
                $violations[] = 'the tests run ' . $count . ' times on a ' . $event . ' event: a branch runs each suite once';
            }
        }

        foreach ($runs('bash scripts/mutation.sh --changed') as $name) {
            if ($this->runsOn($jobs[$name], 'push') || $this->runsOn($jobs[$name], 'schedule')) {
                $violations[] = 'job `' . $name . '` runs the mutation tests on the changed files outside a merge request: there is no base to compare with';
            }
        }

        if (array_filter($runs('bash scripts/mutation.sh --changed'), fn (string $name): bool => $this->runsOn($jobs[$name], 'merge_request_event')) === []) {
            $violations[] = 'no job runs `bash scripts/mutation.sh --changed` on a merge request';
        }

        $scheduled = $jobs['scheduled'] ?? [];
        $lines = PipelineLines::of($scheduled['script'] ?? null);

        foreach (['bash scripts/checks.sh --scheduled', 'bash scripts/mutation.sh'] as $line) {
            if (! in_array($line, $lines, true) || ! $this->runsOn($scheduled, 'schedule')) {
                $violations[] = 'the scheduled job does not run `' . $line . '` on a schedule';
            }
        }

        foreach ($this->smokeDrivers as $key => $value) {
            if (YamlNode::text(YamlNode::at($jobs['smoke'] ?? [], 'variables', $key)) !== $value) {
                $violations[] = 'the smoke job does not set ' . $key . ' to `' . $value . '`';
            }
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $job
     * @param array<string, mixed> $pipeline
     * @return list<string>
     */
    private function inJob(string $name, array $job, array $pipeline): array
    {
        $where = 'job `' . $name . '`';
        $lines = [...PipelineLines::of($job['before_script'] ?? null), ...PipelineLines::of($job['script'] ?? null), ...PipelineLines::of($job['after_script'] ?? null)];

        return [...$this->pinned($where, $job['image'] ?? null), ...PipelineLines::violations($where, $lines), ...$this->inTimeAndClone($where, $job, $pipeline), ...$this->inSwitches($where, $job), ...$this->inService($where, $job, $lines)];
    }

    /**
     * @param array<string, mixed> $job
     * @param array<string, mixed> $pipeline
     * @return list<string>
     */
    private function inTimeAndClone(string $where, array $job, array $pipeline): array
    {
        $violations = [];
        $depth = YamlNode::text(YamlNode::at($job, 'variables', 'GIT_DEPTH') ?? YamlNode::at($pipeline, 'variables', 'GIT_DEPTH'));

        if ($depth !== '0') {
            $violations[] = $where . ' clones with GIT_DEPTH `' . $depth . '`: a shallow clone has no merge base';
        }

        if (preg_match('/^(\d+) minutes?$/', YamlNode::text($job['timeout'] ?? ''), $match) !== 1) {
            $violations[] = $where . ' has no `timeout` written as `<N> minutes`';
        } elseif ((int) $match[1] > $this->maxTimeoutMinutes) {
            $violations[] = $where . ' asks for ' . $match[1] . ' minutes, above the ' . $this->maxTimeoutMinutes . ' the guard allows';
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $job
     * @return list<string>
     */
    private function inSwitches(string $where, array $job): array
    {
        $violations = [];
        $rules = array_map(YamlNode::map(...), YamlNode::items($job['rules'] ?? null));
        $switched = static fn (array $node): bool => in_array($node['when'] ?? '', ['manual', 'never', 'delayed'], true);

        if (($job['allow_failure'] ?? false) !== false) {
            $violations[] = $where . ' may fail (`allow_failure`)';
        }

        if ($switched($job) || array_any($rules, $switched)) {
            $violations[] = $where . ' is manual, delayed or switched off with `when`';
        }

        if (array_key_exists('trigger', $job)) {
            $violations[] = $where . ' starts a child pipeline with `trigger`: the checks run there, out of sight of the guard';
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $job
     * @param list<string> $lines
     * @return list<string>
     */
    private function inService(string $where, array $job, array $lines): array
    {
        $services = array_map(static fn (mixed $service): array => is_string($service) ? ['name' => $service] : YamlNode::map($service), YamlNode::items($job['services'] ?? null));
        $needs = array_any($lines, static fn (string $line): bool => str_starts_with($line, 'composer test:unit') || str_starts_with($line, 'bash scripts/mutation.sh') || str_starts_with($line, 'php artisan migrate') || str_starts_with($line, 'bash scripts/checks.sh --scheduled'));

        if ($needs && $services === []) {
            return [$where . ' runs the tests or the app but has no database service'];
        }

        $violations = [];
        $engine = DatabaseEngine::of($this->databaseImage);

        foreach ($services as $service) {
            if (YamlNode::text($service['name'] ?? '') !== $this->databaseImage) {
                $violations[] = $where . ' starts the service image `' . YamlNode::text($service['name'] ?? '') . '`, which is not DATABASE_IMAGE `' . $this->databaseImage . '`';
            }

            if (YamlNode::text($service['alias'] ?? '') !== 'database') {
                $violations[] = $where . ' gives its service no alias `database`';
            }
        }

        if ($services !== [] && YamlNode::text(YamlNode::at($job, 'variables', 'DB_HOST')) !== 'database') {
            $violations[] = $where . ' does not set DB_HOST to the alias `database` of its service';
        }

        if ($services !== [] && DatabaseEngine::needsPassword($engine) && array_intersect(DatabaseEngine::passwordKeys($engine), array_keys(YamlNode::map($job['variables'] ?? null))) === []) {
            $violations[] = $where . ' sets no password variable of its engine (' . implode(' or ', DatabaseEngine::passwordKeys($engine)) . '): the official image exits without one';
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $job
     */
    private function runsOn(array $job, string $event): bool
    {
        $rules = array_map(YamlNode::map(...), YamlNode::items($job['rules'] ?? null));

        if ($rules === []) {
            return true;
        }

        return array_any($rules, static function (array $rule) use ($event): bool {
            $condition = YamlNode::text($rule['if'] ?? '');

            if (preg_match('/\$CI_PIPELINE_SOURCE != "(\w+)"/', $condition, $match) === 1) {
                return $match[1] !== $event;
            }

            return ! array_any(self::EVENTS, static fn (string $other): bool => str_contains($condition, '== "' . $other . '"')) || str_contains($condition, '== "' . $event . '"');
        });
    }

    /**
     * @return list<string>
     */
    private function pinned(string $where, mixed $image, bool $required = false): array
    {
        $name = YamlNode::text(is_array($image) ? ($image['name'] ?? '') : $image);

        if ($name === '') {
            return $required ? [$where . ' sets no `image`'] : [];
        }

        return preg_match('/@sha256:[0-9a-f]{64}$/', $name) === 1 ? [] : [$where . ' uses the image `' . $name . '`, not pinned by digest'];
    }
}
