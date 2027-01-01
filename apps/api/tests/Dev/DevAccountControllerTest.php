<?php

declare(strict_types=1);

namespace App\Tests\Dev;

use App\DataFixtures\DevAccountsFixtures;
use App\Dev\DevAccount;
use App\Dev\DevAccountController;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class DevAccountControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::getContainer()->get(EntityManagerInterface::class)->createQuery('DELETE FROM '.User::class)->execute();
    }

    // The test environment stands for any other than dev: a sign-in without a password must not be there.
    public function testNeitherTheRouteNorTheServiceExistsOutsideDev(): void
    {
        $this->client->jsonRequest('POST', '/api/_dev/account', ['username' => 'admin']);

        self::assertResponseStatusCodeSame(404);
        self::assertFalse(self::getContainer()->has(DevAccountController::class));
    }

    public function testItOffersOnlyTheAccountsAlreadyLoaded(): void
    {
        self::assertSame([], $this->controller()->all());

        $this->load();

        self::assertEquals([new DevAccount('admin', true), new DevAccount('user', false)], $this->controller()->all());
    }

    public function testTheRightsAreThoseOfTheDatabase(): void
    {
        $this->load();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConnection()->executeStatement("UPDATE app_user SET roles = CASE username WHEN 'user' THEN '[\"ROLE_ADMIN\"]' ELSE '[]' END");
        $entityManager->clear();

        self::assertEquals([new DevAccount('admin', false), new DevAccount('user', true)], $this->controller()->all());
    }

    public function testItSwitchesFromOneAccountToTheOtherThenToNone(): void
    {
        $this->load();

        self::assertSame([200, 'admin'], $this->switchTo('admin'));
        self::assertSame([200, 'user'], $this->switchTo('user'));
        self::assertSame([204, null], $this->switchTo(null));
        self::assertSame([204, null], $this->switchTo(null), 'A visitor may stay one.');
    }

    public function testItOpensNoOtherAccount(): void
    {
        $this->load();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new User('ada@example.com', 'ada'));
        $entityManager->flush();

        self::assertSame([404, null], $this->switchTo('ada'));
    }

    private function load(): void
    {
        self::getContainer()->get(DevAccountsFixtures::class)->load(self::getContainer()->get(EntityManagerInterface::class));
    }

    private function controller(): DevAccountController
    {
        return new DevAccountController(self::getContainer()->get(UserRepository::class), self::getContainer()->get(Security::class));
    }

    /**
     * @return array{int, ?string} the status, then who is signed in
     */
    private function switchTo(?string $username): array
    {
        $request = Request::create('/api/auth/me', 'POST', content: json_encode(['username' => $username], \JSON_THROW_ON_ERROR));
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get(RequestStack::class)->push($request);
        $status = ($this->controller())($request)->getStatusCode();

        return [$status, self::nameOf(self::getContainer()->get(Security::class)->getUser()?->getUserIdentifier())];
    }

    private static function nameOf(?string $email): ?string
    {
        return null === $email ? null : explode('@', $email)[0];
    }
}
