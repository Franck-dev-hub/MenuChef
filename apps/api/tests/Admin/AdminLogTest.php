<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\AdminLog;
use App\Entity\User;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class AdminLogTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $admin;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM '.AdminLog::class)->execute();
        $this->entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $this->admin = new User('ada@example.com', 'ada');
        $this->admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager->persist($this->admin);
        $this->entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->admin, 'JBSWY3DPEHPK3PXP');
    }

    public function testABackOfficeChangeIsLoggedWithoutItsSecrets(): void
    {
        $this->actAsAdminOn('/admin/user');
        $user = new User('bob@example.com', 'bob');
        $user->setPassword('secret-hash');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $user->setRoles(['ROLE_ADMIN']);
        $user->setPassword('another-hash');
        $this->entityManager->flush();
        $id = (string) $user->getId();
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        $logs = $this->logs();
        self::assertSame(['create', 'update', 'delete'], array_map(static fn (AdminLog $log): string => $log->getAction(), $logs));
        foreach ($logs as $log) {
            self::assertSame('ada@example.com', $log->getAdmin());
            self::assertSame(User::class, $log->getEntity());
            self::assertSame($id, $log->getEntityId());
        }
        self::assertSame([[], ['ROLE_ADMIN']], $logs[1]->getChanges()['roles']);
        self::assertSame('hidden', $logs[1]->getChanges()['password']);
        self::assertStringNotContainsString('hash', (string) json_encode(array_map(static fn (AdminLog $log): array => $log->getChanges(), $logs)));
    }

    public function testAChangeOutsideTheBackOfficeIsNotLogged(): void
    {
        $this->actAsAdminOn('/api/auth/me');
        $this->entityManager->persist(new User('bob@example.com', 'bob'));
        $this->entityManager->flush();

        self::assertSame([], $this->logs());
    }

    public function testTheLogIsReadOnly(): void
    {
        $this->actAsAdminOn('/admin/user');
        $this->entityManager->persist(new User('bob@example.com', 'bob'));
        $this->entityManager->flush();
        $log = $this->logs()[0];
        self::getContainer()->get(RequestStack::class)->pop();

        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin/admin-log');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'ada@example.com');
        self::assertSelectorNotExists('form[method="post"]');
        self::assertSelectorExists('.table__cell--actions a[href$="/admin/admin-log/'.$log->getId().'"]');

        $this->client->request('GET', '/admin/admin-log/'.$log->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Created');
        self::assertSelectorTextContains('table', 'hidden');

        foreach (['POST', 'DELETE'] as $method) {
            $this->client->request($method, '/admin/admin-log/'.$log->getId());
            self::assertResponseStatusCodeSame(405);
        }
        self::assertCount(1, $this->logs());
    }

    public function testTurningOff2faIsLoggedOnItsAccount(): void
    {
        $bob = new User('bob@example.com', 'bob');
        $this->entityManager->persist($bob);
        $this->entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($bob, 'JBSWY3DPEHPK3PXP');
        $this->client->loginUser($this->admin);
        $this->client->request('POST', '/admin/user/'.$bob->getId().'/remove-two-factor');

        $this->client->request('GET', '/admin/admin-log?q=bob');

        self::assertSelectorTextContains('table', '2FA turned off');
        self::assertSelectorTextContains('[data-label="On"]', 'bob');
    }

    public function testTheLogIsFilteredByActionAndSearch(): void
    {
        $this->entityManager->persist(new AdminLog('ada@example.com', 'export', User::class, '*', []));
        $this->entityManager->persist(new AdminLog('ada@example.com', 'update', 'maintenance', '-', ['on' => [false, true]]));
        $this->entityManager->flush();
        $this->client->loginUser($this->admin);

        $this->client->request('GET', '/admin/admin-log?action=export');
        self::assertSelectorCount(1, '.table__body .table__row');
        self::assertSelectorTextContains('.table__body', 'all accounts');

        $this->client->request('GET', '/admin/admin-log?q=nobody');
        self::assertSelectorTextContains('.empty', 'No change matches');
    }

    private function actAsAdminOn(string $path): void
    {
        $container = self::getContainer();
        $container->get(RequestStack::class)->push(Request::create($path));
        $container->get(TokenStorageInterface::class)->setToken(new UsernamePasswordToken($this->admin, 'main', $this->admin->getRoles()));
    }

    /**
     * @return list<AdminLog>
     */
    private function logs(): array
    {
        return $this->entityManager->getRepository(AdminLog::class)->findBy([], ['id' => 'ASC']);
    }
}
