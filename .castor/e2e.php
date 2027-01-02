<?php

declare(strict_types=1);

namespace tests;

use Castor\Attribute\AsRawTokens;
use Castor\Attribute\AsTask;

use function Castor\io;
use function Castor\run;

/**
 * @param list<string> $arguments
 */
#[AsTask(name: 'e2e', description: 'Run the Playwright tests against the running dev stack', aliases: ['e2e'])]
function e2e(#[AsRawTokens] array $arguments = []): void
{
    io()->section('Playwright');
    $env = \dotenv();
    run([
        'docker', 'run', '--rm', '--init', '--ipc=host',
        '--network', $env['PROJECT_NAME'].'_default',
        '--user', posix_getuid().':'.posix_getgid(),
        '-e', 'HOME=/tmp',
        // The CI job runs on the host runtime: GitHub's own CI variable tells it apart.
        '-e', 'CI='.(getenv('CI') ? '1' : ''),
        '-v', \root().'/apps/frontend:/app', '-w', '/app',
        'mcr.microsoft.com/playwright:v'.$env['PLAYWRIGHT_VERSION'].'-noble',
        'node_modules/.bin/playwright', 'test', ...$arguments,
    ]);
}

#[AsTask(name: 'main', namespace: 'tests:e2e', description: 'Run the browser tests tagged @main, on a desktop screen only')]
function main_e2e(): void
{
    e2e(['--grep', '@main', '--project=chromium']);
}
