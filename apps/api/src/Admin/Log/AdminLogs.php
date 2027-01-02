<?php

declare(strict_types=1);

namespace App\Admin\Log;

use App\Admin\Listing\EntityList;
use App\Admin\Listing\ListPage;
use App\Admin\Listing\ListQuery;
use App\Admin\Listing\ListRequest;
use App\Entity\AdminLog;
use App\Entity\TwoFactor;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

final readonly class AdminLogs
{
    // Their rows carry the id of an account.
    private const array ACCOUNT = [User::class, TwoFactor::class];

    public function __construct(
        private EntityList $list,
        private EntityManagerInterface $entityManager,
        private Connection $connection,
    ) {
    }

    /**
     * @return ListPage<AdminLogLine>
     */
    public function page(Request $request): ListPage
    {
        $asked = ListRequest::of($request, ['action' => $this->actions(), 'entity' => $this->entities()], ['at'], '-at');
        $where = $parameters = [];
        if ('' !== $asked->search) {
            [$log, $parameters] = $asked->matches(['l.admin', 'l.changes']);
            [$account, $names] = $asked->matches(['u.username', 'u.email'], 'account');
            $where[] = '('.$log.' OR l.entity_id = :exact OR (l.entity IN (:user, :two_factor)
                AND l.entity_id IN (SELECT CAST(u.id AS CHAR) FROM app_user u WHERE '.$account.')))';
            $parameters += $names + ['exact' => $asked->search, 'user' => User::class, 'two_factor' => TwoFactor::class];
        }
        foreach (['action', 'entity'] as $filter) {
            if ('' !== $asked->filters[$filter]) {
                $where[] = 'l.'.$filter.' = :'.$filter;
                $parameters[$filter] = $asked->filters[$filter];
            }
        }
        $page = $this->list->page(new ListQuery(AdminLog::class, $asked, 'admin_log l', 'l.id', $where, $parameters, ['at' => 'l.at']), 50);

        return $page->with($this->lines($page->items));
    }

    /**
     * @return list<AdminLogLine>
     */
    public function latest(int $count): array
    {
        return $this->lines($this->entityManager->getRepository(AdminLog::class)->findBy([], ['id' => 'DESC'], $count));
    }

    /**
     * @return list<AdminLogLine> what admins did on this account, the last first
     */
    public function of(User $user, int $count): array
    {
        return $this->lines($this->entityManager->getRepository(AdminLog::class)->findBy(
            ['entity' => self::ACCOUNT, 'entityId' => (string) $user->getId()],
            ['at' => 'DESC', 'id' => 'DESC'],
            $count,
        ));
    }

    public function line(AdminLog $log): AdminLogLine
    {
        return $this->lines([$log])[0] ?? throw new \LogicException('One log in, one line out.');
    }

    /**
     * @return list<string>
     */
    public function actions(): array
    {
        return $this->distinct('SELECT DISTINCT action FROM admin_log ORDER BY action');
    }

    /**
     * @return list<string>
     */
    public function entities(): array
    {
        return $this->distinct('SELECT DISTINCT entity FROM admin_log ORDER BY entity');
    }

    /**
     * @return list<string>
     */
    private function distinct(string $sql): array
    {
        return array_values(array_filter($this->connection->fetchFirstColumn($sql), \is_string(...)));
    }

    /**
     * @param list<AdminLog> $logs
     *
     * @return list<AdminLogLine>
     */
    private function lines(array $logs): array
    {
        $ids = [];
        foreach ($logs as $log) {
            if (\in_array($log->getEntity(), self::ACCOUNT, true) && ctype_digit($log->getEntityId())) {
                $ids[] = (int) $log->getEntityId();
            }
        }
        $names = [];
        foreach ($this->entityManager->getRepository(User::class)->findBy(['id' => array_unique($ids)]) as $user) {
            $names[(int) $user->getId()] = $user->getUsername();
        }

        return array_map(static function (AdminLog $log) use ($names): AdminLogLine {
            $id = $log->getEntityId();
            $isAccount = \in_array($log->getEntity(), self::ACCOUNT, true);
            $accountId = $isAccount && isset($names[(int) $id]) ? (int) $id : null;
            $on = match (true) {
                null !== $accountId => $names[$accountId],
                $isAccount && '*' === $id => [] === $log->getChanges() ? 'all accounts' : 'some accounts',
                $isAccount => 'account '.$id,
                '-' === $id => AdminLogLine::shortName($log->getEntity()),
                default => AdminLogLine::shortName($log->getEntity()).' '.$id,
            };

            return new AdminLogLine($log, $on, ChangeSummary::of($log), $accountId);
        }, $logs);
    }
}
