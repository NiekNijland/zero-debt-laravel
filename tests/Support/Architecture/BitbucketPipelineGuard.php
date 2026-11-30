<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

final readonly class BitbucketPipelineGuard
{
    public const array RULES = ['bitbucket-pipeline'];

    private const string BASE = 'export CHECK_BASE="$BITBUCKET_PR_DESTINATION_BRANCH"';

    /**
     * @param string $pipelineFile the pipeline file the guard reads
     * @param string $checksScript the project's checks script, whose PARTS table names the parts
     * @param string $databaseImage DATABASE_IMAGE of scripts/kit-config.sh, compared as written
     * @param array<string, string> $smokeDrivers the production drivers the smoke steps set
     * @param list<string> $deployBranches the branches that deploy: each has its own pipeline in `branches`
     * @param string $backendTestCommand the command of the test run, which runs once per trigger
     * @param int $maxTimeMinutes the longest `max-time` a step may ask for
     */
    public function __construct(
        private string $pipelineFile,
        private string $checksScript,
        private string $databaseImage,
        private array $smokeDrivers,
        private array $deployBranches = ['main'],
        private string $backendTestCommand = 'composer test:unit',
        private int $maxTimeMinutes = 120,
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        if (! is_file($this->pipelineFile)) {
            return ['no pipeline at ' . $this->pipelineFile . ': copy ci/bitbucket-pipelines.yml to bitbucket-pipelines.yml'];
        }

        if (! is_file($this->checksScript)) {
            return ['the checks script ' . $this->checksScript . ' does not exist: the parts of the checks steps are read from it'];
        }

        return $this->inPipeline((string) file_get_contents($this->pipelineFile), (string) file_get_contents($this->checksScript));
    }

    /**
     * @return list<string>
     */
    public function inPipeline(string $yaml, string $checksText): array
    {
        $file = YamlNode::parse($yaml);
        $pipelines = YamlNode::map($file['pipelines'] ?? null);

        if ($pipelines === []) {
            return ['the pipeline holds no `pipelines`: it is empty or not YAML'];
        }

        $parts = ChecksParts::of($checksText);
        $violations = [...$this->inFile($file), ...$this->inPullRequests($pipelines, $parts)];

        foreach ($this->deployBranches as $branch) {
            $violations = [...$violations, ...$this->inBranch($branch, $this->branchSteps($pipelines, $branch), $parts)];
        }

        $violations = [...$violations, ...$this->inScheduled($this->steps(YamlNode::at($pipelines, 'custom', 'scheduled')))];

        foreach ($this->allSteps($pipelines) as $step) {
            $violations = [...$violations, ...$this->inStep($step)];
        }

        return array_values(array_unique($violations));
    }

    /**
     * @param array<string, mixed> $file
     * @return list<string>
     */
    private function inFile(array $file): array
    {
        $image = YamlNode::text(YamlNode::at($file, 'image'));
        $violations = $image === '' ? ['the pipeline sets no `image`'] : $this->pinned('the pipeline', $image);
        $service = YamlNode::at($file, 'definitions', 'services', 'database');
        $engine = DatabaseEngine::of($this->databaseImage);

        if (YamlNode::text(YamlNode::at($service, 'image')) !== $this->databaseImage) {
            $violations[] = 'the service `database` is not DATABASE_IMAGE `' . $this->databaseImage . '`';
        }

        if (DatabaseEngine::needsPassword($engine) && array_intersect(DatabaseEngine::passwordKeys($engine), array_keys(YamlNode::map(YamlNode::at($service, 'variables')))) === []) {
            $violations[] = 'the service `database` sets no password variable of its engine (' . implode(' or ', DatabaseEngine::passwordKeys($engine)) . '): the official image exits without one';
        }

        if (YamlNode::text(YamlNode::at($file, 'clone', 'depth')) !== 'full') {
            $violations[] = 'the pipeline does not clone with `depth: full`: a shallow clone has no merge base';
        }

        return $violations;
    }

    /**
     * @param array<string, mixed> $pipelines
     * @param list<string> $parts
     * @return list<string>
     */
    private function inPullRequests(array $pipelines, array $parts): array
    {
        $pullRequests = YamlNode::map($pipelines['pull-requests'] ?? null);
        $steps = $this->steps($pullRequests['**'] ?? null);
        $violations = array_keys($pullRequests) === ['**'] ? [] : ['the pipelines of `pull-requests` are not the single pattern `**`: a pull request that matches another pattern runs another pipeline'];

        foreach ($steps as $step) {
            $lines = $this->lines($step);

            if (array_any($lines, fn (string $line): bool => str_starts_with($line, 'bash scripts/checks.sh') || str_starts_with($line, 'bash scripts/mutation.sh') || $line === $this->backendTestCommand) && ! in_array(self::BASE, $lines, true)) {
                $violations[] = 'step `' . YamlNode::text($step['name'] ?? '') . '` does not run `' . self::BASE . '`';
            }
        }

        $mutation = array_filter($steps, static fn (array $step): bool => in_array('bash scripts/mutation.sh --changed', PipelineLines::of($step['script'] ?? null), true));

        return [...$violations, ...$this->inRun('a pull request', $steps, '--part', $parts), ...$this->inSmoke('a pull request', $steps), ...($mutation === [] ? ['no step runs `bash scripts/mutation.sh --changed` on a pull request'] : [])];
    }

    /**
     * @param list<array<string, mixed>> $steps
     * @param list<string> $parts
     * @return list<string>
     */
    private function inBranch(string $branch, array $steps, array $parts): array
    {
        $where = 'the branch ' . $branch;

        if ($steps === []) {
            return ['no pipeline of `branches` covers the deploying branch ' . $branch];
        }

        $mutation = array_filter($steps, static fn (array $step): bool => in_array('bash scripts/mutation.sh --changed', PipelineLines::of($step['script'] ?? null), true));

        return [...$this->inRun($where, $steps, '--main --part', $parts), ...$this->inSmoke($where, $steps), ...($mutation === [] ? [] : ['a step of ' . $where . ' runs the mutation tests on the changed files: there is no pull request base to compare with'])];
    }

    /**
     * @param list<array<string, mixed>> $steps
     * @param list<string> $parts
     * @return list<string>
     */
    private function inRun(string $where, array $steps, string $flag, array $parts): array
    {
        $violations = [];
        $lines = array_merge(...array_map($this->lines(...), $steps));

        foreach ($parts as $part) {
            $count = count(array_filter($lines, static fn (string $line): bool => $line === 'bash scripts/checks.sh ' . $flag . ' ' . $part));

            if ($count !== 1) {
                $violations[] = 'the steps of ' . $where . ' run part `' . $part . '` ' . $count . ' times: each part of the checks script runs once';
            }
        }

        $tests = count(array_filter($lines, fn (string $line): bool => $line === $this->backendTestCommand));

        return $tests === 1 ? $violations : [...$violations, 'the steps of ' . $where . ' run the tests ' . $tests . ' times: a branch runs each suite once'];
    }

    /**
     * @param list<array<string, mixed>> $steps
     * @return list<string>
     */
    private function inSmoke(string $where, array $steps): array
    {
        $smoke = array_values(array_filter($steps, static fn (array $step): bool => YamlNode::text($step['name'] ?? '') === 'Smoke'));

        if ($smoke === []) {
            return ['no step `Smoke` runs on ' . $where];
        }

        $text = implode("\n", $this->lines($smoke[0]));
        $violations = [];

        foreach ([...$this->smokeDrivers, 'DB_HOST' => '127.0.0.1'] as $key => $value) {
            if (preg_match('/(^|\s)' . preg_quote($key . '=' . $value, '/') . '(\s|$)/', $text) !== 1) {
                $violations[] = 'the smoke step of ' . $where . ' does not set ' . $key . ' to `' . $value . '`';
            }
        }

        return $violations;
    }

    /**
     * @param list<array<string, mixed>> $steps
     * @return list<string>
     */
    private function inScheduled(array $steps): array
    {
        $lines = array_merge(...array_map($this->lines(...), $steps));

        return array_values(array_map(static fn (string $line): string => 'the custom pipeline `scheduled` does not run `' . $line . '`', array_filter(['bash scripts/checks.sh --scheduled', 'bash scripts/mutation.sh'], static fn (string $line): bool => ! in_array($line, $lines, true))));
    }

    /**
     * @param array<string, mixed> $step
     * @return list<string>
     */
    private function inStep(array $step): array
    {
        $name = YamlNode::text($step['name'] ?? '');
        $where = 'step `' . $name . '`';
        $lines = $this->lines($step);
        $violations = [...PipelineLines::violations($where, $lines), ...$this->pinned($where, YamlNode::text(YamlNode::at($step, 'image')))];
        $time = $step['max-time'] ?? null;

        if (! is_int($time)) {
            $violations[] = $where . ' has no integer `max-time`';
        } elseif ($time > $this->maxTimeMinutes) {
            $violations[] = $where . ' asks for ' . $time . ' minutes, above the ' . $this->maxTimeMinutes . ' the guard allows';
        }

        if (YamlNode::text($step['trigger'] ?? '') === 'manual') {
            $violations[] = $where . ' is a manual trigger';
        }

        if (array_key_exists('condition', $step)) {
            $violations[] = $where . ' has a `condition`: a step that is skipped is a check that does not run';
        }

        $needsDatabase = array_any($lines, static fn (string $line): bool => str_starts_with($line, 'composer test:unit') || str_starts_with($line, 'bash scripts/mutation.sh') || str_starts_with($line, 'php artisan migrate') || str_starts_with($line, 'bash scripts/checks.sh'));

        if ($needsDatabase && ! in_array('database', YamlNode::texts($step['services'] ?? null), true)) {
            $violations[] = $where . ' runs the checks or the tests but has no `database` service';
        }

        if (in_array('database', YamlNode::texts($step['services'] ?? null), true) && ! array_any($lines, static fn (string $line): bool => str_contains($line, '/dev/tcp/127.0.0.1/') || str_contains($line, 'pg_isready'))) {
            $violations[] = $where . ' has the `database` service but does not wait for its port: Bitbucket has no health check';
        }

        if (array_any($lines, static fn (string $line): bool => str_contains($line, 'CHECK_HEAD'))) {
            $violations[] = $where . ' sets CHECK_HEAD: a pull request pipeline checks out a merge, so the checks read HEAD';
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    private function pinned(string $where, string $image): array
    {
        return preg_match('/@sha256:[0-9a-f]{64}$/', $image) === 1 || $image === '' ? [] : [$where . ' uses the image `' . $image . '`, not pinned by digest'];
    }

    /**
     * @param array<string, mixed> $step
     * @return list<string>
     */
    private function lines(array $step): array
    {
        return PipelineLines::of($step['script'] ?? null);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function steps(mixed $pipeline): array
    {
        $steps = [];

        foreach (YamlNode::items($pipeline) as $item) {
            $node = YamlNode::map($item);

            if (array_key_exists('step', $node)) {
                $steps[] = YamlNode::map($node['step']);
            }

            $parallel = YamlNode::at($node, 'parallel');
            $inner = array_key_exists('steps', YamlNode::map($parallel)) ? YamlNode::at($parallel, 'steps') : $parallel;
            array_push($steps, ...$this->steps($inner));
        }

        return $steps;
    }

    /**
     * @param array<string, mixed> $pipelines
     * @return list<array<string, mixed>>
     */
    private function allSteps(array $pipelines): array
    {
        $steps = [];

        foreach ($pipelines as $name => $group) {
            if ($name === 'default') {
                array_push($steps, ...$this->steps($group));

                continue;
            }

            foreach (YamlNode::map($group) as $pipeline) {
                array_push($steps, ...$this->steps($pipeline));
            }
        }

        return $steps;
    }

    /**
     * @param array<string, mixed> $pipelines
     * @return list<array<string, mixed>>
     */
    private function branchSteps(array $pipelines, string $branch): array
    {
        foreach (YamlNode::map($pipelines['branches'] ?? null) as $key => $pipeline) {
            $listed = preg_match('/^\{(.*)\}$/', $key, $match) === 1 ? explode(',', $match[1]) : [$key];

            if (in_array($branch, array_map(trim(...), $listed), true)) {
                return $this->steps($pipeline);
            }
        }

        return [];
    }
}
