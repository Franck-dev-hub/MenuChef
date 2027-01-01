<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\SecurityEvent;
use App\Entity\User;
use App\Security\SecurityLog;
use Doctrine\ORM\EntityManagerInterface;

// The security events under the account's email, as kept for 90 days, since it holds that email.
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
        $repository = $this->entityManager->getRepository(SecurityEvent::class);
        // The address may have had another owner, whose IPs are not this account's to read.
        $moved = $repository->findOneBy(['email' => $user->getEmail(), 'type' => SecurityLog::EMAIL_CHANGED], ['id' => 'DESC'])?->getAt();
        $since = max($user->getCreatedAt(), $moved);
        $events = array_filter(
            $repository->findBy(['email' => $user->getEmail()], ['id' => 'ASC']),
            static fn (SecurityEvent $event): bool => $event->getAt() >= $since,
        );

        return array_map(static fn (SecurityEvent $event): array => [
            'at' => $event->getAt()->format(\DATE_ATOM),
            'type' => $event->getType(),
            'ip' => $event->getIp(),
        ], array_values($events));
    }
}
