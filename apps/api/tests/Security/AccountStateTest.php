<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\SecurityEvent;
use App\Entity\User;
use App\Privacy\PersonalDataExport;
use App\Repository\UserRepository;
use App\Security\NativeTokens;
use App\Security\SecurityLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountStateTest extends WebTestCase
{
    private const string EMAIL = 'ada@example.com';
    private const string PASSWORD = 'correct-horse-battery';

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $container = self::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM '.SecurityEvent::class)->execute();
        $this->entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User(self::EMAIL, 'ada');
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $user->verifyEmail();
        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }

    public function testALoginRecordsItsDate(): void
    {
        $this->login();

        self::assertResponseIsSuccessful();
        self::assertNotNull($this->user()->getLastLoginAt());
    }

    public function testAnAppRequestIsNoNewLogin(): void
    {
        $token = self::getContainer()->get(NativeTokens::class)->issue($this->user());

        $this->client->request('GET', '/api/auth/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        self::assertResponseIsSuccessful();
        self::assertNull($this->user()->getLastLoginAt());
    }

    public function testASuspendedAccountIsToldOnlyAfterTheRightPassword(): void
    {
        $this->user()->suspend();
        $this->entityManager->flush();

        $this->login('wrong-password-here');
        self::assertResponseStatusCodeSame(401);
        $this->login();
        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('account_suspended', (string) $this->client->getResponse()->getContent());
        self::assertSame([SecurityLog::LOGIN_FAILED, SecurityLog::LOGIN_SUSPENDED], $this->eventTypes());
    }

    public function testEndingTheSessionsSignsOutTheBrowserAndTheApps(): void
    {
        $this->login();
        $token = self::getContainer()->get(NativeTokens::class)->issue($this->user());

        $this->user()->endSessions();
        $this->entityManager->flush();

        $this->client->request('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertNull(self::getContainer()->get(NativeTokens::class)->resolve($token));
    }

    public function testAFailedLoginIsLoggedWithTheTypedEmailAndTheIp(): void
    {
        $this->login('wrong-password-here', 'Nobody@Example.com');

        $events = $this->entityManager->getRepository(SecurityEvent::class)->findAll();
        self::assertCount(1, $events);
        self::assertSame('nobody@example.com', $events[0]->getEmail());
        self::assertSame('127.0.0.1', $events[0]->getIp());
    }

    public function testASuspendedAccountGetsNoResetLink(): void
    {
        $this->user()->suspend();
        $this->entityManager->flush();

        $this->post('/api/auth/password/forgot', ['email' => self::EMAIL]);

        self::assertResponseStatusCodeSame(204);
        self::assertEmailCount(0);
        self::assertSame([SecurityLog::RESET_ASKED], $this->eventTypes());
    }

    public function testTheExportHoldsTheAccount(): void
    {
        $export = self::getContainer()->get(PersonalDataExport::class)->of($this->user());

        self::assertSame(self::EMAIL, $export['account']['email']);
        self::assertArrayNotHasKey('password', $export['account']);
    }

    private function user(): User
    {
        return self::getContainer()->get(UserRepository::class)->findOneByEmail(self::EMAIL) ?? throw new \LogicException('No account.');
    }

    /**
     * @return list<string>
     */
    private function eventTypes(): array
    {
        $events = $this->entityManager->getRepository(SecurityEvent::class)->findBy([], ['id' => 'ASC']);

        return array_map(static fn (SecurityEvent $event): string => $event->getType(), $events);
    }

    private function login(string $password = self::PASSWORD, string $email = self::EMAIL): void
    {
        $this->post('/api/auth/login', ['login' => $email, 'password' => $password]);
    }

    /**
     * @param array<string, string> $body
     */
    private function post(string $uri, array $body): void
    {
        $this->client->request('POST', $uri, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
