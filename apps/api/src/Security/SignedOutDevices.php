<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * Stops a browser removed from the account's devices: its session, and the cookie that would open a new one.
 */
final readonly class SignedOutDevices
{
    // Kept in the session, not read from the cookie: a browser could drop its cookie to escape.
    public const string SESSION_KEY = 'device';

    public function __construct(
        private Devices $devices,
        private Security $security,
        private JsonEntryPoint $entryPoint,
        private RequestStack $requests,
    ) {
    }

    // Right after the firewall, at 8: the controller must not run for a signed-out browser.
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->hasPreviousSession() || null !== BearerRequest::token($request)) {
            return;
        }
        $key = $request->getSession()->get(self::SESSION_KEY);
        if (!\is_string($key)) {
            return;
        }
        $user = $this->security->getUser();
        if ($user instanceof User && !$this->devices->knows($user, $key)) {
            $this->security->logout(false);
            $event->setResponse($this->entryPoint->start($request));
        }
    }

    // Only "remember me" signs in with no credential on the session firewall.
    #[AsEventListener]
    public function onRemembered(CheckPassportEvent $event): void
    {
        $request = $this->requests->getMainRequest();
        $passport = $event->getPassport();
        if (!$passport instanceof SelfValidatingPassport || !$request instanceof Request || null !== BearerRequest::token($request)) {
            return;
        }
        $user = $passport->getUser();
        $key = Devices::keyOf($request);
        if ($user instanceof User && (null === $key || !$this->devices->knows($user, $key))) {
            throw new BadCredentialsException('This device was signed out.');
        }
    }
}
