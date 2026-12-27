<?php

declare(strict_types=1);

namespace lint;

use Castor\Attribute\AsTask;

use function Castor\io;

#[AsTask(name: 'owned', namespace: 'lint', description: 'Fail when a file the base owns was edited or deleted by hand')]
function owned(): void
{
    io()->section('Files owned by the base');
    $lock = json_decode((string) file_get_contents(\root().'/.base.lock'), true, flags: \JSON_THROW_ON_ERROR);
    $hashes = $lock['hashes'] ?? [];
    if ([] === $hashes) {
        io()->note('.base.lock holds no hash yet: the next "castor base:update" writes them.');

        return;
    }

    $failures = [];
    foreach ($hashes as $path => $hash) {
        $file = \root().'/'.$path;
        if (!is_file($file)) {
            $failures[] = $path.': deleted';
        } elseif ($hash !== owned_hash((string) file_get_contents($file))) {
            $failures[] = $path.': edited';
        }
    }
    if ([] !== $failures) {
        io()->listing($failures);

        throw new \RuntimeException('The next "castor base:update" would undo these changes: move them to an extension file, or make them in the base.');
    }
    io()->success(\sprintf('%d owned files untouched.', \count($hashes)));
}

// Same rule as RenderedFile::hash() of the base: changing one alone fails every project.
function owned_hash(string $contents): string
{
    return hash('sha256', (string) preg_replace('/(\buses: [^\s@]+)@\S+( # \S+)?/', '$1', $contents));
}
