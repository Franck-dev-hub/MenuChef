<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;

// A database that ignores accents would mail the reset link of one account to the owner of another.
final class AccountNameTest extends AccountTestCase
{
    #[TestWith(['adá@example.com'])]
    #[TestWith(['ADA@example.com'])]
    #[TestWith(['ada@example.com '])]
    public function testALookalikeAddressIsAnotherAccount(string $email): void
    {
        $users = self::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class);

        self::assertNotNull($users->findOneBy(['email' => self::EMAIL]));
        self::assertNull($users->findOneBy(['email' => $email]));
    }
}
