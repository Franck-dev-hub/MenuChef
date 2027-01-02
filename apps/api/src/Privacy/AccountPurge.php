<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\AccountDeletion;
use App\Entity\InactivityNotice;
use App\Entity\User;
use App\Security\Admins;
use App\Security\SecurityLog;
use App\Security\SecurityMails;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Deletes the accounts whose deletion is due, pauses the unused ones, and deletes those unused for years after a warning mail.
 * Admins are never paused nor purged for inactivity, and the last admin never at all.
 */
final readonly class AccountPurge
{
    // A run deletes, pauses or warns this many at most: the rest waits for the next day.
    private const int BATCH = 100;
    private const string SQL_DATE = 'Y-m-d H:i:s';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private Admins $admins,
        private SecurityLog $log,
        private SecurityMails $mails,
        #[Autowire(param: 'app.unverified_deleted_after')] private string $unverifiedDeletedAfter,
        #[Autowire(param: 'app.paused_after')] private string $pausedAfter,
        #[Autowire(param: 'app.deleted_after')] private string $deletedAfter,
    ) {
    }

    /**
     * @return array{deleted: int, paused: int, warned: int}
     */
    public function run(): array
    {
        $deleted = 0;
        $now = new \DateTimeImmutable();
        /** @var list<AccountDeletion> $due */
        $due = $this->entityManager->createQuery('SELECT d FROM '.AccountDeletion::class.' d WHERE d.dueAt <= :now')
            ->setParameter('now', $now)->setMaxResults(self::BATCH)->getResult();
        foreach ($due as $deletion) {
            $deleted += (int) $this->delete($deletion->getUser());
        }

        // No batch: a flood of fake sign-ups would hold addresses and usernames for days.
        $deleted += (int) $this->entityManager->getConnection()->executeStatement(
            'DELETE FROM app_user WHERE email_verified_at IS NULL AND created_at < :limit AND NOT JSON_CONTAINS(roles, :admin)',
            ['limit' => $now->modify('-'.$this->unverifiedDeletedAfter)->format(self::SQL_DATE), 'admin' => '"ROLE_ADMIN"'],
        );

        $paused = 0;
        foreach ($this->unused($now->modify('-'.$this->pausedAfter), 'u.paused_at IS NULL AND u.suspended_at IS NULL') as $user) {
            $user->pause();
            $this->log->record(SecurityLog::ACCOUNT_PAUSED, $user->getEmail(), '');
            $this->mails->paused($user);
            ++$paused;
        }

        $limit = $now->modify('-'.$this->deletedAfter);
        // Used since the limit: its old warning goes, so a later one starts over.
        $this->entityManager->getConnection()->executeStatement(
            'DELETE n FROM inactivity_notice n JOIN app_user u ON u.id = n.user_id WHERE (COALESCE(u.last_login_at, u.created_at) >= :login'
            .' OR EXISTS (SELECT 1 FROM account_device d WHERE d.user_id = u.id AND d.last_seen_at >= :seen))',
            ['login' => $limit->format(self::SQL_DATE), 'seen' => $limit->format(self::SQL_DATE)],
        );

        $warned = 0;
        // Those warned within the grace month wait: they would fill the batch.
        $waiting = 'NOT EXISTS (SELECT 1 FROM inactivity_notice n WHERE n.user_id = u.id AND n.sent_at > :warnedBefore)';
        $warnedBefore = $now->modify('-'.ltrim(InactivityNotice::GRACE, '+'))->format(self::SQL_DATE);
        foreach ($this->unused($limit, $waiting, ['warnedBefore' => $warnedBefore]) as $user) {
            $notice = $this->entityManager->find(InactivityNotice::class, $user);
            if (!$notice instanceof InactivityNotice) {
                $notice = new InactivityNotice($user);
                $this->entityManager->persist($notice);
                $this->entityManager->flush();
                $this->mails->inactive($user, $notice->dueAt());
                ++$warned;
            } elseif ($notice->dueAt() <= $now) {
                $deleted += (int) $this->delete($user);
            }
        }

        return ['deleted' => $deleted, 'paused' => $paused, 'warned' => $warned];
    }

    /**
     * Not an admin, no login and no device seen since the limit.
     *
     * @param array<string, string> $parameters
     *
     * @return list<User>
     */
    private function unused(\DateTimeImmutable $limit, string $condition, array $parameters = []): array
    {
        $ids = $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT u.id FROM app_user u WHERE NOT JSON_CONTAINS(u.roles, :admin) AND COALESCE(u.last_login_at, u.created_at) < :login'
            .' AND NOT EXISTS (SELECT 1 FROM account_device d WHERE d.user_id = u.id AND d.last_seen_at >= :seen)'
            .' AND '.$condition.' ORDER BY u.id LIMIT '.self::BATCH,
            ['admin' => '"ROLE_ADMIN"', 'login' => $limit->format(self::SQL_DATE), 'seen' => $limit->format(self::SQL_DATE)] + $parameters,
        );

        return [] === $ids ? [] : $this->entityManager->getRepository(User::class)->findBy(['id' => $ids]);
    }

    private function delete(User $user): bool
    {
        if ($this->admins->isLast($user)) {
            return false;
        }
        $this->log->record(SecurityLog::ACCOUNT_DELETED, $user->getEmail(), '');
        // Rows that belong to the account go with it, by their foreign keys.
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return true;
    }
}
