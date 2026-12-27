<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\AccountDeletion;
use App\Entity\AccountDevice;
use App\Entity\InactivityNotice;
use App\Entity\User;
use App\Privacy\AccountPurge;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AccountLifecycleTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM '.User::class)->execute();
    }

    public function testADueDeletionGoesButNotTheLastAdmin(): void
    {
        $ada = $this->account('ada');
        $admin = $this->account('root', ['ROLE_ADMIN']);
        foreach ([$ada, $admin] as $user) {
            $this->entityManager->persist(new AccountDeletion($user));
        }
        $this->entityManager->flush();
        $this->entityManager->createQuery('UPDATE '.AccountDeletion::class." d SET d.dueAt = '2000-01-01'")->execute();

        self::assertSame(['deleted' => 1, 'warned' => 0], $this->purge());

        self::assertNull($this->find('ada'));
        self::assertInstanceOf(User::class, $this->find('root'), 'The back office keeps one admin.');
    }

    public function testAnUnusedAccountIsWarnedThenDeletedAMonthLater(): void
    {
        $this->account('ada', created: '-4 years');
        $this->account('bob', created: '-4 years');
        $this->account('new');
        $this->account('root', ['ROLE_ADMIN'], created: '-4 years');

        self::assertSame(['deleted' => 0, 'warned' => 2], $this->purge());
        self::assertEmailCount(2);
        self::assertSame(['deleted' => 0, 'warned' => 0], $this->purge(), 'Warned once.');

        // Bob comes back: a device seen since the warning keeps the account.
        $bob = $this->find('bob');
        self::assertInstanceOf(User::class, $bob);
        $this->entityManager->persist(new AccountDevice($bob, str_repeat('b', 64), AccountDevice::WEB, 'Firefox', 'Linux'));
        $this->entityManager->flush();
        $this->entityManager->createQuery('UPDATE '.InactivityNotice::class." n SET n.sentAt = '2000-01-01'")->execute();

        self::assertSame(['deleted' => 1, 'warned' => 0], $this->purge());
        self::assertNull($this->find('ada'));
        self::assertInstanceOf(User::class, $this->find('bob'));
        self::assertInstanceOf(User::class, $this->find('new'));
        self::assertInstanceOf(User::class, $this->find('root'), 'Admins are never purged for inactivity.');
    }

    /**
     * @param list<string> $roles
     */
    private function account(string $name, array $roles = [], string $created = 'now'): User
    {
        $user = new User($name.'@example.com', $name);
        $user->setRoles($roles);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $this->entityManager->getConnection()->executeStatement('UPDATE app_user SET created_at = ? WHERE id = ?', [(new \DateTimeImmutable($created))->format('Y-m-d H:i:s'), $user->getId()]);

        return $user;
    }

    private function find(string $name): ?User
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(User::class)->findOneBy(['username' => $name]);
    }

    /**
     * @return array{deleted: int, warned: int}
     */
    private function purge(): array
    {
        $this->entityManager->clear();

        return self::getContainer()->get(AccountPurge::class)->run();
    }
}
