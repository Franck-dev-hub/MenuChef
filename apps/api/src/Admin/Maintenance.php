<?php

declare(strict_types=1);

namespace App\Admin;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Twig\Attribute\AsTwigFunction;

/**
 * The maintenance switch: the API answers 503, which the web app shows as its maintenance page.
 */
// After the firewall (priority 8), so it knows whether an admin is asking.
#[AsEventListener(priority: 4)]
final readonly class Maintenance
{
    // Admins keep the app, and the login stays open: an admin must reach the switch.
    private const string OPEN = '#^/(admin|api/auth/(login|token|logout|external(/(login|token|[a-z]+/(start|open|callback)))?)$)#';

    private string $flag;

    public function __construct(
        private Security $security,
        #[Autowire(param: 'kernel.project_dir')] string $projectDir,
        #[Autowire(param: 'kernel.environment')] string $environment,
    ) {
        // In the var/state/ volume, it outlives a release and costs no query. The tests share var/ with dev.
        $this->flag = $projectDir.'/var/state/maintenance.'.$environment;
    }

    #[AsTwigFunction('maintenance_on')]
    public function isOn(): bool
    {
        return is_file($this->flag);
    }

    /**
     * @param string $message shown to visitors, empty for none
     */
    public function turnOn(string $message = '', ?\DateTimeImmutable $until = null): void
    {
        $notice = json_encode(['message' => $message, 'until' => $until?->format(\DATE_ATOM)], \JSON_THROW_ON_ERROR);
        // Only the release image comes with it.
        if (!is_dir(\dirname($this->flag))) {
            mkdir(\dirname($this->flag), recursive: true);
        }
        // Renamed into place: a request never reads half a file.
        file_put_contents($this->flag.'.new', $notice);
        rename($this->flag.'.new', $this->flag);
    }

    public function turnOff(): void
    {
        if ($this->isOn()) {
            unlink($this->flag);
        }
    }

    /**
     * @return array{message: string, until: \DateTimeImmutable|null} until null once past: a time gone by would only mislead
     */
    public function notice(): array
    {
        $notice = $this->isOn() ? json_decode((string) file_get_contents($this->flag), true) : null;
        $message = \is_array($notice) ? $notice['message'] ?? null : null;
        $until = \is_array($notice) ? $notice['until'] ?? null : null;
        $until = \is_string($until) ? \DateTimeImmutable::createFromFormat(\DATE_ATOM, $until) : false;

        return [
            'message' => \is_string($message) ? $message : '',
            'until' => false !== $until && $until > new \DateTimeImmutable() ? $until : null,
        ];
    }

    public function __invoke(RequestEvent $event): void
    {
        // Decoded as the router does: /%61pi is /api.
        $path = rawurldecode($event->getRequest()->getPathInfo());
        if (!$event->isMainRequest() || !str_starts_with($path, '/api') || 1 === preg_match(self::OPEN, $path)
            || !$this->isOn() || $this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        $notice = $this->notice();
        $event->setResponse(new JsonResponse(
            ['error' => 'maintenance', 'message' => $notice['message'], 'until' => $notice['until']?->format(\DATE_ATOM)],
            Response::HTTP_SERVICE_UNAVAILABLE,
        ));
    }
}
