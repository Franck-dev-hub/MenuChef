<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\ClientNetwork;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The "Report the error" button of the error page: a plain-text mail to the team.
 */
final readonly class ErrorReportController
{
    /** The fields kept, each cut to a length: the body comes from anyone. */
    private const array FIELDS = [
        'code' => 3,
        'page' => 300,
        'referrer' => 300,
        'occurredAt' => 40,
        'version' => 40,
        'language' => 10,
        'userAgent' => 300,
        'viewport' => 20,
        'account' => 60,
        'lastRequest' => 400,
    ];

    public function __construct(
        private MailerInterface $mailer,
        private RateLimiterFactoryInterface $errorReportLimiter,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
        #[Autowire(env: 'ERROR_REPORT_TO')] private string $to,
    ) {
    }

    #[Route('/api/error-reports', name: 'error_report', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        if (!$this->errorReportLimiter->create(ClientNetwork::of($request))->consume()->isAccepted()) {
            return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $body = $request->toArray();
        $report = [];
        foreach (self::FIELDS as $field => $length) {
            $value = $body[$field] ?? null;
            if (\is_string($value) && '' !== trim($value)) {
                $report[$field] = mb_substr((string) preg_replace('/\p{C}+/u', ' ', $value), 0, $length);
            }
        }
        if (1 !== preg_match('/^[1-5]\d\d$/', $report['code'] ?? '')) {
            return new JsonResponse(['error' => 'invalid_code'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $report['receivedAt'] = new \DateTimeImmutable()->format(\DATE_ATOM);
        $lines = array_map(static fn (string $field, string $value): string => \sprintf('%-12s %s', $field.':', $value), array_keys($report), $report);
        $this->mailer->send(
            (new Email())
                ->from($this->from)
                ->to($this->to)
                ->subject(\sprintf('Error %s on %s', $report['code'], $report['page'] ?? '?'))
                ->text(implode("\n", $lines)),
        );

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
