<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\AccountDevice;
use App\Entity\AdminLog;
use App\Entity\SecurityEvent;
use App\Repository\UserRepository;
use App\Security\TwoFactor\TwoFactorCodes;
use Symfony\Component\DomCrawler\Crawler;

final class UserAdminTest extends AdminTestCase
{
    public function testSuspendingEndsTheSessionsAndReactivatingLetsBackIn(): void
    {
        $stamp = $this->bob->getSessionStamp();

        $this->client->request('POST', $this->url('suspend'));
        self::assertResponseRedirects();
        self::assertTrue($this->bob()->isSuspended());
        self::assertNotSame($stamp, $this->bob()->getSessionStamp());

        $this->client->request('POST', $this->url('reactivate'));
        self::assertFalse($this->bob()->isSuspended());
    }

    public function testTheAccountPageAndTheLogsLeadToTheAccounts(): void
    {
        $this->client->request('POST', $this->url('suspend'));
        // As typed at login: a username, in any case, or a name that is no account.
        $this->entityManager->createQuery('DELETE FROM '.SecurityEvent::class)->execute();
        $this->entityManager->persist(new SecurityEvent('login_failed', 'BOB', '203.0.113.8'));
        $this->entityManager->persist(new SecurityEvent('login_failed', 'nobody', '203.0.113.8'));
        $this->entityManager->flush();
        $bob = '/admin/user/'.$this->bob->getId();
        $ada = '/admin/user/'.$this->admin->getId();

        $this->client->request('GET', $bob);
        self::assertAnySelectorTextSame('[data-label="Change"]', 'Suspended');
        self::assertSelectorExists('[data-label="Admin"] a[href="'.$ada.'"]');

        $this->client->request('GET', '/admin/admin-log');
        self::assertSelectorExists('[data-label="Admin"] a[href="'.$ada.'"]');
        self::assertSelectorExists('[data-label="On"] a[href="'.$bob.'"]');

        $this->client->request('GET', '/admin/security-log?q=203.0.113.8');
        self::assertSelectorCount(2, '[data-label="Email"]');
        self::assertSelectorCount(1, '[data-label="Email"] a[href="'.$bob.'"]');
    }

    public function testAnActionThatChangesAnAccountTakesPostOnly(): void
    {
        $this->client->request('GET', $this->url('suspend'));

        self::assertResponseStatusCodeSame(405);
        self::assertFalse($this->bob()->isSuspended());
    }

    public function testAnAdminCannotLockOutTheirOwnAccount(): void
    {
        $this->client->request('POST', '/admin/user/'.$this->admin->getId().'/suspend');

        self::assertResponseStatusCodeSame(403);
    }

    public function testSigningOutEverywhereChangesTheStamp(): void
    {
        $stamp = $this->bob->getSessionStamp();

        $this->client->request('POST', $this->url('end-sessions'));

        self::assertNotSame($stamp, $this->bob()->getSessionStamp());
    }

    public function testOneDeviceIsSignedOutAndTheOthersStay(): void
    {
        $phone = new AccountDevice($this->bob, str_repeat('a', 64), AccountDevice::WEB, 'Firefox', 'Android');
        $laptop = new AccountDevice($this->bob, str_repeat('b', 64), AccountDevice::WEB, 'Chrome', 'Linux');
        $other = new AccountDevice($this->admin, str_repeat('c', 64), AccountDevice::WEB, 'Edge', 'Windows');
        foreach ([$phone, $laptop, $other] as $device) {
            $this->entityManager->persist($device);
        }
        $this->entityManager->flush();
        $url = $this->url('devices/'.$phone->getId().'/sign-out');
        $stamp = $this->bob->getSessionStamp();

        $crawler = $this->client->request('GET', $this->url(''));
        $this->client->submit($crawler->filter('form[action="'.$url.'"]')->form());
        self::assertResponseRedirects($this->url(''));
        $this->client->followRedirect();

        self::assertSelectorNotExists('form[action="'.$url.'"]');
        self::assertAnySelectorTextSame('[data-label="Change"]', 'Signed out of Firefox, Android');
        self::assertSame($stamp, $this->bob()->getSessionStamp());
        self::assertSame(1, $this->entityManager->getRepository(AccountDevice::class)->count(['user' => $this->bob()]));
        self::assertSame(1, $this->entityManager->getRepository(AdminLog::class)->count([]));

        // The device of another account.
        $this->client->request('POST', $this->url('devices/'.$other->getId().'/sign-out'));
        self::assertResponseStatusCodeSame(404);
    }

    public function testTurningOff2faForALostPhoneTakesTheAdminRoleAndSignsTheAccountOut(): void
    {
        $codes = self::getContainer()->get(TwoFactorCodes::class);
        $this->bob->setRoles(['ROLE_EDITOR', 'ROLE_ADMIN']);
        $codes->enable($this->bob, 'JBSWY3DPEHPK3PXP');
        $stamp = $this->bob->getSessionStamp();

        $this->client->request('POST', $this->url('remove-two-factor'));

        self::assertFalse(self::getContainer()->get(TwoFactorCodes::class)->isOn($this->bob()));
        self::assertSame(['ROLE_EDITOR', 'ROLE_USER'], $this->bob()->getRoles());
        self::assertNotSame($stamp, $this->bob()->getSessionStamp());
    }

    public function testTheAdminSendsAResetLink(): void
    {
        $this->client->request('POST', $this->url('send-reset-link'));

        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage() ?? throw new \LogicException('No mail.'), 'To', 'bob@example.com');
    }

    public function testTheResetLinkOpensAPageOfTheApp(): void
    {
        $languages = self::getContainer()->getParameter('app.languages');
        self::assertIsArray($languages);
        foreach ($languages as $language) {
            self::assertIsString($language);
            $this->client->request('POST', $this->url('send-reset-link'), server: ['HTTP_ACCEPT_LANGUAGE' => $language]);
            $mails = self::getMailerMessages();
            self::assertEmailTextBodyContains(end($mails) ?: throw new \LogicException('No mail.'), '/'.$language.'/reset-password?');
        }
    }

    public function testTheExportIsAJsonFileAndIsLogged(): void
    {
        $this->client->request('GET', $this->url('export'));

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename="account-'.$this->bob->getId().'.json"');
        self::assertStringContainsString('bob@example.com', (string) $this->client->getResponse()->getContent());
        $log = $this->entityManager->getRepository(AdminLog::class)->findOneBy(['action' => 'export']);
        self::assertInstanceOf(AdminLog::class, $log);
        self::assertSame('ada@example.com', $log->getAdmin());
    }

    public function testTheRolesDialogGrantsAndRemovesTheAdminRole(): void
    {
        $this->bob->setRoles(['ROLE_EDITOR']);
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->bob, 'JBSWY3DPEHPK3PXP');
        $stamp = $this->bob->getSessionStamp();

        $form = $this->client->request('GET', $this->url(''))->filter('form[name="roles"]')->form();
        $form['admin']->tick();
        $this->client->submit($form);
        self::assertSame(['ROLE_EDITOR', 'ROLE_ADMIN', 'ROLE_USER'], $this->bob()->getRoles());
        self::assertNotSame($stamp, $this->bob()->getSessionStamp());

        $form = $this->client->request('GET', $this->url(''))->filter('form[name="roles"]')->form();
        $form['admin']->untick();
        $this->client->submit($form);
        self::assertSame(['ROLE_EDITOR', 'ROLE_USER'], $this->bob()->getRoles());
    }

    public function testTheAdminRoleIsRefusedWithout2fa(): void
    {
        $stamp = $this->bob->getSessionStamp();

        $dialog = $this->client->request('GET', $this->url(''))->filter('form[name="roles"]');
        self::assertCount(1, $dialog->filter('input[name="admin"][disabled]'));
        self::assertCount(1, $dialog->filter('button[type="submit"][disabled]'));
        // A hand-made request, past the greyed box.
        $this->client->request('POST', $this->url('roles'), ['admin' => '1']);
        $this->client->followRedirect();

        self::assertAnySelectorTextContains('body', 'an admin needs 2FA on first');
        self::assertSame(['ROLE_USER'], $this->bob()->getRoles());
        self::assertSame($stamp, $this->bob()->getSessionStamp());
    }

    public function testAnAdminFromBeforeTheRuleSavedUnchangedKeepsTheRole(): void
    {
        $this->bob->setRoles(['ROLE_ADMIN']);
        $this->entityManager->flush();

        $this->client->submit($this->client->request('GET', $this->url(''))->filter('form[name="roles"]')->form());

        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $this->bob()->getRoles());
    }

    public function testDeletingAsksForTheUsername(): void
    {
        $this->client->request('POST', $this->url('delete'), ['username' => 'ada']);
        self::assertSame('bob', $this->bob()->getUsername());

        $this->client->request('POST', $this->url('delete'), ['username' => 'bob']);
        self::assertResponseRedirects('/admin/user');
        self::assertNull(self::getContainer()->get(UserRepository::class)->findOneByEmail('bob@example.com'));
    }

    public function testASuspendedAccountGetsNoResetLink(): void
    {
        $this->bob->suspend();
        $this->entityManager->flush();

        $this->client->request('POST', $this->url('send-reset-link'));

        self::assertResponseStatusCodeSame(403);
        self::assertEmailCount(0);
    }

    public function testTheExportHoldsTheDaysOfUse(): void
    {
        $this->client->request('GET', '/api/auth/me');
        $this->client->request('GET', $this->url('export'));

        self::assertSame([], json_decode((string) $this->client->getResponse()->getContent(), true)['activity'] ?? null, 'Bob never opened the app.');
    }

    public function testTheAccountPageKeepsItsButtonsWhenSuspended(): void
    {
        $buttons = fn (): array => $this->client->request('GET', $this->url(''))->filter('.page-head__actions .button')->each(static fn (Crawler $button): string => $button->text());
        $before = $buttons();
        $this->bob->suspend();
        $this->entityManager->flush();

        self::assertSame(['Roles', 'Export data', 'Send a reset link', 'Sign out everywhere'], $before);
        self::assertSame($before, $buttons());
        self::assertSelectorExists('[data-dialog-open="reset"][disabled]');
        self::assertSelectorExists('form[action$="/reactivate"]');
    }

    public function testOnesOwnPageOffersNothingThatLocksItOut(): void
    {
        $this->client->request('GET', '/admin/user/'.$this->admin->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('dialog:not(.jump), form[action*="/admin/user/"]');
    }
}
