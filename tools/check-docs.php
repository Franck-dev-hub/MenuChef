<?php

declare(strict_types=1);

// Checks the layout and note format of docs/ described in docs/documentation/.

const MAX_ENTRIES = 12;
const MAX_DESCRIPTION = 100;

final class DocsCheck
{
    /** @var list<string> */
    private array $errors = [];

    public function __construct(private readonly string $root)
    {
    }

    /**
     * @return list<string>
     */
    public function run(): array
    {
        foreach (['README.md', 'AGENTS.md'] as $file) {
            if (is_file($this->root . '/' . $file)) {
                $this->checkLinks($file);
            }
        }

        if (!is_dir($this->root . '/docs')) {
            $this->error('docs', 'folder missing');

            return $this->errors;
        }

        $this->checkFolder('docs');

        return $this->errors;
    }

    private function checkFolder(string $dir): void
    {
        $notes = [];
        $folders = [];

        foreach (scandir($this->root . '/' . $dir) ?: [] as $name) {
            if (str_starts_with($name, '.')) {
                continue;
            }

            $path = $dir . '/' . $name;

            if (is_dir($this->root . '/' . $path)) {
                $folders[] = $name;
                $this->checkFolder($path);
            } elseif (str_ends_with($name, '.md') && 'index.md' !== $name) {
                $notes[] = $name;
                $this->checkNote($path);
            }
        }

        if ([] !== $notes && [] !== $folders) {
            $this->error($dir, 'holds both notes and subfolders');
        }

        $index = $dir . '/index.md';

        if (!is_file($this->root . '/' . $index)) {
            $this->error($dir, 'index.md missing');

            return;
        }

        $this->checkLinks($index);
        $targets = $this->indexTargets($index);

        if (count($targets) > MAX_ENTRIES) {
            $this->error($index, sprintf('%d entries, %d at most', count($targets), MAX_ENTRIES));
        }

        foreach ($notes as $note) {
            if (!in_array($note, $targets, true)) {
                $this->error($index, sprintf('note %s missing from the index', $note));
            }
        }

        foreach ($folders as $folder) {
            if (!in_array($folder . '/index.md', $targets, true)) {
                $this->error($index, sprintf('folder %s/ missing from the index', $folder));
            }
        }
    }

    private function checkNote(string $path): void
    {
        $this->checkLinks($path);
        $frontMatter = $this->frontMatter($path);

        if (null === $frontMatter) {
            $this->error($path, 'frontmatter missing');

            return;
        }

        $name = $frontMatter['name'] ?? '';
        $description = $frontMatter['description'] ?? '';

        if ('' === $name) {
            $this->error($path, 'frontmatter name missing');
        } elseif (basename($path, '.md') !== $name) {
            $this->error($path, sprintf('name "%s" differs from the file name', $name));
        }

        if ('' === $description) {
            $this->error($path, 'frontmatter description missing');
        } elseif (mb_strlen($description) > MAX_DESCRIPTION) {
            $this->error($path, sprintf('description of %d characters, %d at most', mb_strlen($description), MAX_DESCRIPTION));
        }

        foreach ($frontMatter['related'] ?? [] as $related) {
            if (!$this->exists(dirname($path), $related)) {
                $this->error($path, sprintf('related %s not found', $related));
            }
        }
    }

    /**
     * Reads `key: value` lines and the `related:` list without a YAML parser.
     *
     * @return array{name?: string, description?: string, related?: list<string>}|null
     */
    private function frontMatter(string $path): ?array
    {
        $lines = explode("\n", (string) file_get_contents($this->root . '/' . $path));

        if ('---' !== rtrim($lines[0])) {
            return null;
        }

        $fields = [];

        foreach (array_slice($lines, 1) as $line) {
            $line = rtrim($line);

            if ('---' === $line) {
                return $fields;
            }

            if (1 === preg_match('/^\s+-\s+(.+)$/', $line, $m)) {
                $fields['related'][] = $this->unquote($m[1]);
            } elseif (1 === preg_match('/^(name|description):\s*(.*)$/', $line, $m)) {
                $fields[$m[1]] = $this->unquote($m[2]);
            }
        }

        // No closing line: not a frontmatter.
        return null;
    }

    /**
     * @return list<string>
     */
    private function indexTargets(string $index): array
    {
        preg_match_all('/^- \[[^\]]*\]\(([^)\s]+)\)/m', (string) file_get_contents($this->root . '/' . $index), $m);

        return $m[1];
    }

    private function checkLinks(string $path): void
    {
        $text = (string) file_get_contents($this->root . '/' . $path);
        // Links shown as code are examples, not links.
        $text = (string) preg_replace('/^(```|~~~).*?^\1/ms', '', $text);
        $text = (string) preg_replace('/`[^`\n]*`/', '', $text);
        preg_match_all('/\]\(([^)\s]+)\)/', $text, $m);

        foreach ($m[1] as $target) {
            if (1 === preg_match('/^([a-z][a-z0-9+.-]*:|#)/i', $target)) {
                continue;
            }

            if (!$this->exists(dirname($path), explode('#', $target)[0])) {
                $this->error($path, sprintf('link %s not found', $target));
            }
        }
    }

    private function exists(string $dir, string $target): bool
    {
        return '' !== $target && file_exists($this->root . '/' . $dir . '/' . $target);
    }

    private function unquote(string $value): string
    {
        $value = trim($value);

        if (1 === preg_match('/^(["\'])(.*)\1$/', $value, $m)) {
            return '"' === $m[1] ? stripcslashes($m[2]) : $m[2];
        }

        return $value;
    }

    private function error(string $file, string $reason): void
    {
        $this->errors[] = sprintf('ERROR %s: %s', $file, $reason);
    }
}

$errors = (new DocsCheck(dirname(__DIR__)))->run();

foreach ($errors as $error) {
    echo $error . "\n";
}

echo [] === $errors ? "Docs OK\n" : sprintf("%d error(s)\n", count($errors));

exit([] === $errors ? 0 : 1);
