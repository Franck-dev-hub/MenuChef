<?php

declare(strict_types=1);

namespace App\Dev;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The branch and commit being served, read from the git folder at each call: a switch of branch restarts nothing.
 */
final readonly class GitCheckout
{
    public function __construct(#[Autowire('/run/project-git')] private string $folder)
    {
    }

    public function branch(): ?string
    {
        [, $branch] = explode('ref: refs/heads/', trim($this->read('HEAD'))) + [1 => null];

        return $branch;
    }

    // From the log of HEAD, not refs/heads: a worktree keeps those in another folder, not mounted here.
    public function commit(): ?string
    {
        $lines = explode("\n", trim($this->read('logs/HEAD')));
        // Each line: the commit before, the commit after, then who and why.
        $commit = explode(' ', end($lines))[1] ?? null;

        return null === $commit ? null : substr($commit, 0, 7);
    }

    private function read(string $file): string
    {
        $files = new Filesystem();
        $path = $this->folder.'/'.$file;

        return $files->exists($path) ? $files->readFile($path) : '';
    }
}
