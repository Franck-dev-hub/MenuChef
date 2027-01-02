<?php

declare(strict_types=1);

namespace App\Admin\Account;

use App\Admin\Listing\EntityList;
use App\Admin\Listing\ListPage;
use App\Admin\Listing\ListQuery;
use App\Admin\Listing\ListRequest;
use App\Entity\AccountDeletion;
use App\Entity\TwoFactor;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

final readonly class Accounts
{
    private const array STATUSES = [
        'active' => 'u.suspended_at IS NULL AND u.paused_at IS NULL AND d.user_id IS NULL AND u.email_verified_at IS NOT NULL',
        'admin' => "JSON_CONTAINS(u.roles, '\"ROLE_ADMIN\"')",
        'unverified' => 'u.email_verified_at IS NULL',
        'suspended' => 'u.suspended_at IS NOT NULL',
        'paused' => 'u.paused_at IS NOT NULL AND d.user_id IS NULL',
        'deletion' => 'd.user_id IS NOT NULL',
    ];
    private const array TWO_FACTOR = ['on' => 't.user_id IS NOT NULL', 'off' => 't.user_id IS NULL'];
    private const array COLUMNS = ['id' => 'u.id', 'name' => 'u.username', 'last' => 'u.last_login_at', 'created' => 'u.created_at'];

    public function __construct(private EntityList $list, private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return ListPage<Account>
     */
    public function page(Request $request): ListPage
    {
        $page = $this->list->page(self::query($request), 25);

        return $page->with($this->of($page->items));
    }

    /**
     * @return iterable<list<Account>> batches, see EntityList
     */
    public function batches(Request $request): iterable
    {
        foreach ($this->list->batches(self::query($request), 500) as $users) {
            yield $this->of($users);
        }
    }

    /**
     * @return array<string, string> the search and filters in use
     */
    public function filters(Request $request): array
    {
        $asked = self::query($request)->request;

        return array_filter(['search' => $asked->search, ...$asked->filters], static fn (string $value): bool => '' !== $value);
    }

    /**
     * @return ListQuery<User>
     */
    private static function query(Request $request): ListQuery
    {
        $asked = ListRequest::of($request, ['status' => array_keys(self::STATUSES), 'two_factor' => array_keys(self::TWO_FACTOR)], array_keys(self::COLUMNS), 'id');
        [$search, $parameters] = '' === $asked->search ? [null, []] : $asked->matches(['u.username', 'u.email']);
        $where = array_values(array_filter([
            $search,
            self::STATUSES[$asked->filters['status']] ?? null,
            self::TWO_FACTOR[$asked->filters['two_factor']] ?? null,
        ]));

        return new ListQuery(
            User::class,
            $asked,
            'app_user u LEFT JOIN two_factor t ON t.user_id = u.id AND t.confirmed_at IS NOT NULL LEFT JOIN account_deletion d ON d.user_id = u.id',
            'u.id',
            $where,
            $parameters,
            self::COLUMNS,
        );
    }

    public function one(User $user): Account
    {
        return $this->of([$user])[0] ?? throw new \LogicException('One account in, one out.');
    }

    /**
     * @param list<User> $users
     *
     * @return list<Account>
     */
    private function of(array $users): array
    {
        $twoFactor = [];
        foreach ($this->entityManager->getRepository(TwoFactor::class)->findBy(['user' => $users]) as $row) {
            $twoFactor[(int) $row->getUser()->getId()] = $row->isConfirmed();
        }
        $due = [];
        foreach ($this->entityManager->getRepository(AccountDeletion::class)->findBy(['user' => $users]) as $row) {
            $due[(int) $row->getUser()->getId()] = $row->getDueAt();
        }

        return array_map(static fn (User $user): Account => new Account($user, $twoFactor[(int) $user->getId()] ?? false, $due[(int) $user->getId()] ?? null), $users);
    }
}
