<?php

declare(strict_types=1);

namespace lint;

use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;

use function Castor\io;

#[AsTask(name: 'changelog', namespace: 'lint', description: 'Fail on release notes missing, empty or left out of the index')]
function changelog(
    #[AsOption(description: 'A tag, such as v1.2.0-rc.1: its version must have notes')]
    string $release = '',
): void {
    io()->section('Changelog');
    $folder = \root().'/'.\changelog\FOLDER;
    $versions = \changelog\versions();
    $failures = [];
    $sorted = $versions;
    usort($sorted, static fn (string $a, string $b): int => version_compare($b, $a));
    if ($sorted !== $versions || \count(array_unique($versions)) !== \count($versions)) {
        $failures[] = 'index.json: each version once, the newest first';
    }
    foreach ($versions as $version) {
        $failures = [...$failures, ...notes_failures($version)];
    }
    foreach (glob($folder.'/*.json') ?: [] as $file) {
        $version = basename($file, '.json');
        if ('index' !== $version && !\in_array($version, $versions, true)) {
            $failures[] = \sprintf('%s.json: missing from index.json', $version);
        }
    }
    $version = preg_replace('/^v|-rc\.\d+$/', '', $release);
    if ('' !== $release && !\in_array($version, $versions, true)) {
        $failures[] = \sprintf('%s has no notes: run "castor changelog:new %s"', $release, $version);
    }
    if ([] !== $failures) {
        io()->listing($failures);

        throw new \RuntimeException('Fix the release notes in '.\changelog\FOLDER.'/.');
    }
    io()->success('Every release has its notes.');
}

/**
 * @return list<string>
 */
function notes_failures(string $version): array
{
    if (1 !== preg_match(\changelog\VERSION, $version)) {
        return [\sprintf('index.json: "%s" is not a version such as 1.2.0', $version)];
    }
    $data = json_decode((string) @file_get_contents(\changelog\file_path($version)), true);
    if (!\is_array($data) || !\is_string($data['date'] ?? null) || !\is_array($data['notes'] ?? null)) {
        return [\sprintf('%s.json: missing, or without its date and notes', $version)];
    }
    $failures = [];
    foreach (\changelog\languages() as $language) {
        $notes = $data['notes'][$language] ?? null;
        $filled = \is_array($notes) && [] !== $notes && [] === array_filter($notes, static fn (mixed $note): bool => !\is_string($note) || '' === trim($note));
        if (!$filled) {
            $failures[] = \sprintf('%s.json: no notes in %s', $version, $language);
        }
    }

    return $failures;
}
