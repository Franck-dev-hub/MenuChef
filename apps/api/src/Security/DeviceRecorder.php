<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Names each browser that signs in, mails the account when one is new, and notes when each is used.
 * The apps sign in through NativeLoginSuccess, which records them with their token.
 */
final readonly class DeviceRecorder
{
    public function __construct(
        private Devices $devices,
        private SecurityMails $mails,
        private Security $security,
    ) {
    }

    #[AsEventListener]
    public function onLogin(LoginSuccessEvent $event): void
    {
        // A bearer request logs in on every call of the app: its sign-in was recorded with its token.
        $user = $event->getUser();
        if (!$user instanceof User || 'main' !== $event->getFirewallName()) {
            return;
        }
        $request = $event->getRequest();
        Devices::nameBrowser($request);
        $key = (string) Devices::keyOf($request);
        $request->getSession()->set(SignedOutDevices::SESSION_KEY, $key);
        $device = $this->devices->signedIn($user, $key, AccountDevice::WEB, (string) $request->headers->get('User-Agent'));
        if ($device instanceof AccountDevice) {
            $this->mails->newDevice($user, $device);
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest()) {
            return;
        }
        $cookie = $request->attributes->get(Devices::NEW_COOKIE);
        if (\is_string($cookie)) {
            $event->getResponse()->headers->setCookie(Devices::cookie($cookie, $request->isSecure()));
        }
        // Only where the controller already read the account: see ActivityRecorder in the back-office option.
        if ('auth_me' !== $request->attributes->get('_route') || !$event->getResponse()->isSuccessful()) {
            return;
        }
        $user = $this->security->getUser();
        $key = Devices::keyOf($request);
        if ($user instanceof User && null !== $key) {
            $this->devices->seen($user, $key);
        }
    }
}
