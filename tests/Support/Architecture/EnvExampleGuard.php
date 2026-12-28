<?php

declare(strict_types=1);

namespace Tests\Support\Architecture;

use RuntimeException;

final readonly class EnvExampleGuard
{
    /**
     * @param list<string> $configFolders the folders whose env() calls the example must name, relative to the root
     * @param list<string> $otherReaders files that read a key outside those folders (a compose file, a framework config, a script)
     */
    public function __construct(
        private PhpFileInspector $inspector,
        private string $root,
        private string $example,
        private array $configFolders,
        private array $otherReaders = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public function violations(): array
    {
        $example = $this->root . '/' . $this->example;
        throw_unless(is_file($example), RuntimeException::class, 'the environment example ' . $this->example . ' does not exist: a guard over a missing file would pass');

        preg_match_all('/^[ \t]*#?[ \t]*([A-Z][A-Z0-9_]*)=/m', (string) file_get_contents($example), $matches);
        $named = array_values(array_unique($matches[1]));
        $violations = [];
        $read = [];

        foreach ($this->configFolders as $folder) {
            foreach ($this->inspector->phpFiles($this->root . '/' . $folder) as $file) {
                $path = mb_substr($file, mb_strlen($this->root) + 1);

                foreach ($this->envCalls((string) file_get_contents($file)) as [$line, $key]) {
                    if ($key === null) {
                        $violations[] = $path . ':' . $line . ': env() with a key that is not a literal cannot be compared with ' . $this->example;

                        continue;
                    }

                    $read[] = $key;

                    if (! in_array($key, $named, true)) {
                        $violations[] = $path . ':' . $line . ': ' . $key . ' is read and ' . $this->example . ' does not name it: add the line, commented out when the default stands';
                    }
                }
            }
        }

        foreach ($this->otherReaders as $file) {
            throw_unless(is_file($this->root . '/' . $file), RuntimeException::class, 'the reader ' . $file . ' does not exist: remove it from the thin test');
            $contents = (string) file_get_contents($this->root . '/' . $file);

            foreach ($this->envCalls($contents) as [, $key]) {
                $read[] = $key ?? '';
            }

            preg_match_all('/\$\{([A-Z][A-Z0-9_]*)/', $contents, $interpolated);
            $read = [...$read, ...$interpolated[1]];
        }

        foreach (array_diff($named, $read) as $key) {
            $violations[] = $this->example . ': ' . $key . ' is read by nothing: remove the line';
        }

        sort($violations);

        return $violations;
    }

    /**
     * @return list<array{int, string|null}>
     */
    private function envCalls(string $source): array
    {
        if (! PhpSource::mentions($source, ['env'])) {
            return [];
        }

        $calls = [];

        foreach (PhpCallReader::calls($source) as $call) {
            if ($call['kind'] === 'function' && $call['name'] === 'env') {
                $argument = $call['arguments'][0] ?? '';
                $calls[] = [$call['line'], preg_match('/^\'([A-Z][A-Z0-9_]*)\'$/', $argument, $matches) === 1 ? $matches[1] : null];
            }
        }

        return $calls;
    }
}
