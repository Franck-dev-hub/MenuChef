<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

// The last login of each account, shown in the back office.
#[AsEventListener]
final readonly class LoginRecorder
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        // A login by its owner only: an app token logs in again on every request of the app.
        $user = $event->getUser();
        if ($user instanceof User && OwnerLogin::is($event->getPassport())) {
            $user->recordLogin();
            $this->entityManager->flush();
        }
    }
}
