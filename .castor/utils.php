<?php

declare(strict_types=1);

use Castor\Context;
use Symfony\Component\Process\Process;

use function Castor\context;
use function Castor\run;

function runtime(): Runtime
{
    return Runtime::from(context()['RUNTIME']);
}

function root(): string
{
    return dirname(__DIR__);
}

/**
 * The compose files of an environment, as written by the base in docker/stack/.
 *
 * @return list<string>
 */
function stack_files(string $environment): array
{
    $list = root().'/docker/stack/'.$environment;
    if (!is_file($list)) {
        throw new RuntimeException(sprintf('No %s stack: docker/stack/%s is missing.', $environment, $environment));
    }

    return array_values(array_filter(array_map(trim(...), file($list) ?: []), static fn (string $line): bool => '' !== $line));
}

/**
 * @param list<string> $arguments
 */
function docker_compose(array $arguments, ?Context $context = null): Process
{
    // Checked here: castor evaluates `enabled` before the context exists.
    if (Runtime::Host !== runtime()) {
        throw new RuntimeException('This task drives the Docker stack: run it on the host, or set CASTOR_RUNTIME=host.');
    }
    if (!is_file(root().'/.env.local')) {
        throw new RuntimeException('.env.local is missing. Run "castor setup:env" first.');
    }

    $files = [];
    foreach (stack_files('dev') as $file) {
        array_push($files, '-f', $file);
    }

    return run(
        ['docker', 'compose', ...$files, '--env-file', '.env', '--env-file', '.env.local', ...$arguments],
        context: ($context ?? context())->withWorkingDirectory(root())->withEnvironment(['PROJECT_GIT_DIR' => git_dir()]),
    );
}

// Empty outside a git checkout: Compose then mounts nothing.
function git_dir(): string
{
    $git = run(
        ['git', 'rev-parse', '--absolute-git-dir'],
        context: context()->withWorkingDirectory(root())->withQuiet()->withAllowFailure(),
    );

    return $git->isSuccessful() ? trim($git->getOutput()) : '';
}

/**
 * @param list<string>          $command
 * @param array<string, string> $environment
 */
function exec_in(App $app, array $command, array $environment = [], ?Context $context = null): Process
{
    $context ??= context();

    if (Runtime::Ci === runtime()) {
        return run($command, context: $context
            ->withWorkingDirectory($app->directory())
            ->withEnvironment($environment));
    }

    $envFlags = [];
    foreach ($environment as $name => $value) {
        array_push($envFlags, '-e', $name.'='.$value);
    }

    return docker_compose(['exec', '-T', ...$envFlags, $app->value, ...$command], $context);
}

/**
 * Runs as the owner of the tables: the account of the app cannot change them. The CI has one account for both.
 *
 * @param list<string> $command
 */
function exec_as_owner(array $command): Process
{
    return exec_in(App::Backend, ['sh', '-c', 'DATABASE_URL="${DATABASE_OWNER_URL:-$DATABASE_URL}" exec "$@"', 'sh', ...$command]);
}

/**
 * @return array<string, string>
 */
function dotenv(string $file = '.env'): array
{
    $parse = static fn (string $path): array => is_file($path)
        ? (new Symfony\Component\Dotenv\Dotenv())->parse((string) file_get_contents($path))
        : [];
    $values = $parse(root().'/'.$file);

    // Layered as docker_compose() layers it, so a task names the same stack as Compose.
    return '.env' === $file ? [...$values, ...$parse(root().'/.env.local')] : $values;
}
