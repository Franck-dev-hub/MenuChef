<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\AdminLog;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AdminTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;
    protected User $admin;
    protected User $bob;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM '.AdminLog::class)->execute();
        $this->entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $this->admin = new User('ada@example.com', 'ada');
        $this->admin->setRoles(['ROLE_ADMIN']);
        $this->admin->verifyEmail();
        $this->bob = new User('bob@example.com', 'bob');
        $this->bob->verifyEmail();
        $this->entityManager->persist($this->admin);
        $this->entityManager->persist($this->bob);
        $this->entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->admin, 'JBSWY3DPEHPK3PXP');
        $this->client->loginUser($this->admin);
    }

    protected function url(string $action): string
    {
        return rtrim('/admin/user/'.$this->bob->getId().'/'.$action, '/');
    }

    protected function bob(): User
    {
        $this->entityManager->clear();

        return self::getContainer()->get(UserRepository::class)->findOneByEmail('bob@example.com') ?? throw new \LogicException('No account.');
    }
}
