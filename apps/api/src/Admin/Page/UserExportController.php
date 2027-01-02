<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Account\Account;
use App\Admin\Account\Accounts;
use App\Entity\AdminLog;
use App\Entity\User;
use App\Privacy\PersonalDataExport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

final class UserExportController extends AbstractController
{
    // A spreadsheet runs a cell that starts with = + - @, and may split a value at a ; or a tab: a quote keeps it text.
    private const string FORMULA = '/(^|[;,\t\r\n])(?=[=+\-@\t\r])/';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Accounts $accounts,
    ) {
    }

    #[Route('/admin/user/{id:user<\d{1,9}>}/export', name: 'admin_user_export', methods: ['GET'])]
    public function one(User $user, PersonalDataExport $export): Response
    {
        $this->log((string) $user->getId());
        $response = new JsonResponse($export->of($user), json: false);
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        $response->headers->set('Content-Disposition', 'attachment; filename="account-'.$user->getId().'.json"');

        return $response;
    }

    #[Route('/admin/user/export.csv', name: 'admin_user_export_csv', methods: ['GET'])]
    public function all(Request $request): StreamedResponse
    {
        $this->log('*', array_map(static fn (string $value): array => [null, $value], $this->accounts->filters($request)));
        $response = new StreamedResponse(function () use ($request): void {
            $out = fopen('php://output', 'w');
            \assert(false !== $out);
            fputcsv($out, ['id', 'username', 'email', 'roles', 'signed_up', 'last_login', 'suspended', 'two_factor'], escape: '');
            foreach ($this->accounts->batches($request) as $accounts) {
                foreach ($accounts as $account) {
                    fputcsv($out, self::row($account), escape: '');
                }
                $this->entityManager->clear();
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="accounts-'.date('Y-m-d').'.csv"');

        return $response;
    }

    /**
     * @return list<string>
     */
    private static function row(Account $account): array
    {
        $user = $account->user;

        return [
            (string) $user->getId(),
            self::cell($user->getUsername()),
            self::cell($user->getEmail()),
            implode(' ', $user->getRoles()),
            $user->getCreatedAt()->format(\DATE_ATOM),
            $user->getLastLoginAt()?->format(\DATE_ATOM) ?? '',
            $user->getSuspendedAt()?->format(\DATE_ATOM) ?? '',
            $account->twoFactor ? 'yes' : 'no',
        ];
    }

    /**
     * No row changes, so the log listener sees nothing: who took a copy is written here.
     *
     * @param array<string, array{mixed, mixed}> $changes
     */
    private function log(string $id, array $changes = []): void
    {
        $this->entityManager->persist(new AdminLog((string) $this->getUser()?->getUserIdentifier(), 'export', User::class, $id, $changes));
        $this->entityManager->flush();
    }

    private static function cell(string $value): string
    {
        return (string) preg_replace(self::FORMULA, "$1'", $value);
    }
}
