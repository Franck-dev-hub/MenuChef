<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LogoutEvent;

#[AsEventListener]
final readonly class NativeLogout
{
    public function __construct(private NativeTokens $tokens)
    {
    }

    public function __invoke(LogoutEvent $event): void
    {
        $token = BearerRequest::token($event->getRequest());
        if (null !== $token) {
            $this->tokens->revoke($token);
        }
    }
}
