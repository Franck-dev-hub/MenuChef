<?php

declare(strict_types=1);

namespace App\Command;

use App\Privacy\AccountPurge;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

// The app runs it once a day on its own, see PurgeTrigger: this is for a run by hand or from a timer.
#[AsCommand('app:accounts:purge', 'Delete the accounts due for deletion or never verified, pause, warn or delete the unused ones')]
final readonly class PurgeAccountsCommand
{
    public function __construct(private AccountPurge $purge)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $done = $this->purge->run();
        $io->success(\sprintf('%d deleted, %d paused, %d warned.', $done['deleted'], $done['paused'], $done['warned']));

        return Command::SUCCESS;
    }
}
