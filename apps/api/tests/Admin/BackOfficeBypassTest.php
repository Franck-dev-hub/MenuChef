<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\AccountDevice;
use App\Entity\AdminLog;

final class BackOfficeBypassTest extends AdminTestCase
{
    public function testAnEncodedPathIsLoggedAsTheOthers(): void
    {
        $this->client->request('POST', str_replace('/admin', '/%61dmin', $this->url('suspend')));

        self::assertTrue($this->bob()->isSuspended());
        self::assertSame(1, $this->entityManager->getRepository(AdminLog::class)->count(['action' => 'update']));
    }

    public function testAFakeTokenDoesNotReviveASignedOutBrowser(): void
    {
        $this->admin->setPassword('any-hash');
        $this->entityManager->flush();
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin/user');
        self::assertResponseIsSuccessful();
        // The session names a device the account no longer lists.
        $session = $this->client->getRequest()->getSession();
        $session->set('device', str_repeat('b', 64));
        $session->save();
        self::assertSame(0, $this->entityManager->getRepository(AccountDevice::class)->count(['key' => str_repeat('b', 64)]));

        $this->client->request('GET', '/admin/user', server: ['HTTP_AUTHORIZATION' => 'Bearer '.str_repeat('a', 64)]);

        self::assertResponseStatusCodeSame(401);
    }
}
