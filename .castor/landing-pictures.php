<?php

declare(strict_types=1);

namespace landing;

use Castor\Attribute\AsTask;

use function Castor\io;
use function Castor\run;

#[AsTask(name: 'pictures', namespace: 'landing', description: 'Turn the drawings of tools/section-pictures/ into the pictures of the landing')]
function pictures(): void
{
    $env = \dotenv();
    run([
        'docker', 'run', '--rm', '--init', '--ipc=host',
        '--user', posix_getuid().':'.posix_getgid(),
        '-e', 'HOME=/tmp',
        '-v', \root().'/apps/frontend:/app', '-w', '/app',
        'mcr.microsoft.com/playwright:v'.$env['PLAYWRIGHT_VERSION'].'-noble',
        'node', 'tools/section-pictures.mjs',
    ]);
    io()->success('Pictures written to apps/frontend/public/images/landing/.');
}
