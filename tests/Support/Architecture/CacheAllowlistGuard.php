<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

final readonly class CacheAllowlistGuard
{
    private CacheShapeReader $shapes;

    /**
     * @param array<array-key, mixed> $config the cache config
     * @param list<string> $projectNamespaces
     */
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $source,
        private array $config,
        array $projectNamespaces,
    ) {
        $this->shapes = new CacheShapeReader($projectNamespaces);
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $violations = $this->listViolations();

        foreach ($this->inspector->phpFiles($this->root . '/' . $this->source) as $file) {
            $violations = [...$violations, ...$this->writeViolations((string) file_get_contents($file), mb_substr($file, mb_strlen($this->root) + 1) . ':')];
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    public function inSource(string $source): array
    {
        return [...$this->listViolations(), ...$this->writeViolations($source, '')];
    }

    /**
     * @return list<string>
     */
    private function listed(): array
    {
        $listed = $this->config['serializable_classes'] ?? false;

        return is_array($listed) ? array_values(array_filter($listed, is_string(...))) : [];
    }

    /**
     * @return list<string>
     */
    private function listViolations(): array
    {
        if (! array_key_exists('serializable_classes', $this->config) || (! is_array($this->config['serializable_classes']) && $this->config['serializable_classes'] !== false)) {
            return ["the cache config must set 'serializable_classes' => false, or list every class a cached value can hold: otherwise a cached payload can build any object"];
        }

        $violations = [];
        $listed = $this->listed();

        foreach ($listed as $class) {
            if (! $this->shapes->isProject($class)) {
                continue;
            }

            $nested = $this->shapes->nested($class);

            foreach (array_diff($nested['classes'], $listed) as $missing) {
                $violations[] = $class . ' is listed in serializable_classes and holds ' . $missing . ', which is not listed: it comes back as an incomplete object';
            }

            foreach ($nested['unknown'] as $reason) {
                $violations[] = $class . ' is listed in serializable_classes and ' . $reason . ': declare a type that names every class';
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    private function writeViolations(string $source, string $prefix): array
    {
        $violations = [];
        $listed = $this->listed();

        foreach (CacheWriteReader::writes($source) as $write) {
            $where = $prefix . $write['line'] . ': ' . $write['method'] . '() ';

            if ($write['method'] === 'putMany') {
                $violations[] = $where . 'writes several keys at once, whose values cannot be read: write one key per call';

                continue;
            }

            $found = $this->shapes->of($write['value'], $write['class'], $write['function'], $write['names']);

            foreach ($found['unknown'] as $reason) {
                $violations[] = $where . 'caches ' . $reason . ': cache arrays and scalars, and declare the type at the call';
            }

            foreach (array_diff($found['classes'], $listed) as $class) {
                $violations[] = $where . 'caches ' . $class . ', which serializable_classes does not list: cache an array, or list the class and every class it holds';
            }
        }

        return $violations;
    }
}
