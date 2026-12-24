<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\SecurityEvent;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

// The security events under the account's email, as kept for 90 days: IPs included, they are its own.
final readonly class SecurityLogData implements PersonalData
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function key(): string
    {
        return 'securityLog';
    }

    public function export(User $user): array
    {
        $events = $this->entityManager->getRepository(SecurityEvent::class)->findBy(['email' => $user->getEmail()], ['at' => 'ASC']);

        return array_map(static fn (SecurityEvent $event): array => [
            'at' => $event->getAt()->format(\DATE_ATOM),
            'type' => $event->getType(),
            'ip' => $event->getIp(),
        ], $events);
    }
}
