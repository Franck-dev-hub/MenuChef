<?php

declare(strict_types=1);

namespace docker;

use Castor\Attribute\AsArgument;
use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;

use function Castor\context;
use function Castor\io;

#[AsTask(name: 'up', description: 'Start the dev stack', aliases: ['up'])]
function up(): void
{
    \docker_compose(['up', '-d', '--wait']);
    display_urls();
}

#[AsTask(name: 'stop', description: 'Stop the dev stack', aliases: ['stop'])]
function stop(): void
{
    \docker_compose(['stop']);
}

#[AsTask(name: 'down', description: 'Remove the dev stack, its volumes with --volumes')]
function down(
    #[AsOption(description: 'Also remove the volumes, so the database')]
    bool $volumes = false,
): void {
    \docker_compose(['down', '--remove-orphans', ...($volumes ? ['--volumes'] : [])]);
}

#[AsTask(name: 'build', description: 'Build and start the dev stack, or rebuild one service')]
function build(
    #[AsOption(description: 'Rebuild and restart this service only')]
    ?string $service = null,
): void {
    if (null !== $service) {
        \docker_compose(['up', '--build', '--no-deps', '-d', $service]);

        return;
    }

    \docker_compose(['up', '--build', '-d', '--wait']);
    display_urls();
}

#[AsTask(name: 'terminal', description: 'Open a shell in a dev container', aliases: ['terminal'])]
function terminal(
    #[AsArgument(description: 'Service to enter')]
    string $service = 'api',
): void {
    \docker_compose(
        ['exec', $service, 'sh', '-c', 'command -v bash >/dev/null && exec bash; exec sh'],
        context()->withTty()->withAllowFailure(),
    );
}

#[AsTask(name: 'logs', description: 'Follow the logs of the dev stack, or of one service')]
function logs(
    #[AsArgument(description: 'Service to follow')]
    ?string $service = null,
): void {
    \docker_compose(['logs', '-f', ...(null === $service ? [] : [$service])], context()->withAllowFailure());
}

function display_urls(): void
{
    $env = \dotenv();
    $url = 'http://'.$env['PROJECT_DOMAIN'];

    io()->success('The dev stack is running');
    io()->definitionList(
        ['Web app' => $url],
        ['API' => $url.'/api'],
        ['Styleguide' => $url.'/_styleguide'],
        ['Without docker-gen-hosts' => 'http://localhost:'.$env['HTTP_PORT']],
    );
    // The auth option's dev accounts, as DevAccountsFixtures.php writes them: change both together.
    if (is_file(\root().'/apps/api/src/DataFixtures/DevAccountsFixtures.php')) {
        io()->definitionList(
            ['Admin' => 'admin@menuchef.test'],
            ['User' => 'user@menuchef.test'],
            ['Password' => 'tabula-dev-password'],
            ['Admin 2FA code' => 'castor 2fa, or secret TABULADEVADMINTWOFACTORSECRETKEY'],
        );
    }
}
