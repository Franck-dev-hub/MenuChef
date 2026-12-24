<?php

declare(strict_types=1);

namespace App\Security;

use App\Security\TwoFactor\CodeRefused;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

#[AsEventListener]
final readonly class LoginFailureRecorder
{
    public function __construct(private SecurityLog $log)
    {
    }

    public function __invoke(LoginFailureEvent $event): void
    {
        // A bad app token is no login attempt: the app only replays what it was given.
        if ('native' === $event->getFirewallName()) {
            return;
        }
        $exception = $event->getException();
        // The first step of a 2FA login: the right password, not yet a failure.
        if ($exception instanceof CodeRefused && CodeRefused::REQUIRED === $exception->getMessageKey()) {
            return;
        }
        $type = match (true) {
            $exception instanceof CodeRefused => SecurityLog::CODE_FAILED,
            $exception instanceof TooManyLoginAttemptsAuthenticationException => SecurityLog::LOGIN_THROTTLED,
            $exception instanceof AccountStatusException => SecurityLog::LOGIN_SUSPENDED,
            default => SecurityLog::LOGIN_FAILED,
        };
        $body = json_decode($event->getRequest()->getContent(), true);
        $login = \is_array($body) && \is_string($body['login'] ?? null) ? $body['login'] : '';
        $this->log->record($type, $login);
    }
}
