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
 * Deletes the accounts whose deletion is due, and those unused for too long after a warning mail.
 * Admins are never purged for inactivity, and the last admin never at all.
 */
final readonly class AccountPurge
{
    // A run deletes or warns this many at most: the rest waits for the next day.
    private const int BATCH = 100;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private Admins $admins,
        private SecurityLog $log,
        private SecurityMails $mails,
        #[Autowire(param: 'app.inactive_after')] private string $inactiveAfter,
    ) {
    }

    /**
     * @return array{deleted: int, warned: int}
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

        // Used again since its warning: the account stays, and a later warning starts over.
        $this->entityManager->getConnection()->executeStatement(
            'DELETE FROM inactivity_notice n USING app_user u WHERE n.user_id = u.id AND (u.last_login_at > n.sent_at'
            .' OR EXISTS (SELECT 1 FROM account_device d WHERE d.user_id = u.id AND d.last_seen_at > n.sent_at))',
        );

        $warned = 0;
        $limit = $now->modify('-'.$this->inactiveAfter);
        foreach ($this->unused($limit, $now->modify('-'.ltrim(InactivityNotice::GRACE, '+'))) as $user) {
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

        return ['deleted' => $deleted, 'warned' => $warned];
    }

    /**
     * Not an admin, no login and no device seen since the limit, and not warned within the grace month:
     * those wait, and would fill the batch.
     *
     * @return list<User>
     */
    private function unused(\DateTimeImmutable $limit, \DateTimeImmutable $warnedBefore): array
    {
        $ids = $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT u.id FROM app_user u WHERE u.roles::text NOT LIKE ? AND COALESCE(u.last_login_at, u.created_at) < ?'
            .' AND NOT EXISTS (SELECT 1 FROM account_device d WHERE d.user_id = u.id AND d.last_seen_at >= ?)'
            .' AND NOT EXISTS (SELECT 1 FROM inactivity_notice n WHERE n.user_id = u.id AND n.sent_at > ?) ORDER BY u.id LIMIT '.self::BATCH,
            ['%"ROLE_ADMIN"%', $limit->format('Y-m-d H:i:s'), $limit->format('Y-m-d H:i:s'), $warnedBefore->format('Y-m-d H:i:s')],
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
