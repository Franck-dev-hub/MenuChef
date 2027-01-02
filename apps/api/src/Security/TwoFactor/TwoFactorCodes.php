<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use App\Entity\User;
use App\Security\Admins;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use ParagonIE\ConstantTime\Base32;
use Psr\Clock\ClockInterface;

/**
 * TOTP codes of an authenticator app (Aegis, Google Authenticator), and single-use backup codes.
 */
final readonly class TwoFactorCodes
{
    private const int PERIOD = 30;
    private const int BACKUP_CODES = 10;
    // No 0, 1, i, l or o: a code copied from paper must not be misread.
    private const string ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private SecretBox $box,
        private ClockInterface $clock,
    ) {
    }

    public function of(User $user): ?TwoFactor
    {
        return $this->entityManager->getRepository(TwoFactor::class)->findOneBy(['user' => $user]);
    }

    public function isOn(User $user): bool
    {
        return true === $this->of($user)?->isConfirmed();
    }

    /**
     * A new secret, off until a first code confirms it: a scan that failed locks no one out.
     *
     * @return array{secret: string, uri: string, qr: string}
     */
    public function start(User $user): array
    {
        $this->forget($user);
        // 160 bits, as RFC 4226 advises: 32 characters, short enough to type by hand.
        $totp = $this->totp(Base32::encodeUpperUnpadded(random_bytes(20)), $user);
        $this->entityManager->persist(new TwoFactor($user, $this->box->seal($totp->getSecret())));
        $this->entityManager->flush();
        $svg = new Writer(new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd()))->writeString($totp->getProvisioningUri());

        return ['secret' => $totp->getSecret(), 'uri' => $totp->getProvisioningUri(), 'qr' => 'data:image/svg+xml;base64,'.base64_encode($svg)];
    }

    /**
     * @return list<string>|null the backup codes, shown once, or null for a wrong code
     */
    public function confirm(User $user, string $code): ?array
    {
        $twoFactor = $this->of($user);
        if (!$twoFactor instanceof TwoFactor || $twoFactor->isConfirmed() || !$this->checkTotp($twoFactor, $code)) {
            return null;
        }
        $twoFactor->confirm();

        return $this->renewBackupCodes($twoFactor);
    }

    // Set on in one go, without a scan: for the dev accounts and the tests.
    public function enable(User $user, string $secret): void
    {
        $this->forget($user);
        $twoFactor = new TwoFactor($user, $this->box->seal($secret));
        $twoFactor->confirm();
        $this->entityManager->persist($twoFactor);
        $this->entityManager->flush();
    }

    // A TOTP code, or a backup code that is then spent.
    public function check(TwoFactor $twoFactor, string $code): bool
    {
        $code = strtolower((string) preg_replace('/[^0-9a-z]/i', '', $code));
        if (1 === preg_match('/^\d{6}$/', $code)) {
            return $this->checkTotp($twoFactor, $code);
        }
        $hash = hash('sha256', $code);
        $left = array_values(array_filter($twoFactor->getBackupCodes(), static fn (string $known): bool => !hash_equals($known, $hash)));
        if (\count($left) === \count($twoFactor->getBackupCodes())) {
            return false;
        }
        $twoFactor->setBackupCodes($left);
        $this->entityManager->flush();

        return true;
    }

    /**
     * @return list<string>
     */
    public function renewBackupCodes(TwoFactor $twoFactor): array
    {
        $codes = [];
        for ($i = 0; $i < self::BACKUP_CODES; ++$i) {
            $code = '';
            for ($j = 0; $j < 8; ++$j) {
                $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
            $codes[] = substr($code, 0, 4).'-'.substr($code, 4);
        }
        $twoFactor->setBackupCodes(array_map(static fn (string $code): string => hash('sha256', str_replace('-', '', $code)), $codes));
        $this->entityManager->flush();

        return $codes;
    }

    // The admin role goes with it: given back only once 2FA is on again.
    public function remove(User $user): void
    {
        Admins::demote($user);
        $this->forget($user);
        $this->entityManager->flush();
    }

    private function forget(User $user): void
    {
        $twoFactor = $this->of($user);
        if ($twoFactor instanceof TwoFactor) {
            $this->entityManager->remove($twoFactor);
            $this->entityManager->flush();
        }
    }

    // The step before and after count too: the phone's clock may drift by a few seconds.
    private function checkTotp(TwoFactor $twoFactor, string $code): bool
    {
        $totp = $this->totp($this->box->open($twoFactor->getSecret()), $twoFactor->getUser());
        $now = intdiv($this->clock->now()->getTimestamp(), self::PERIOD);
        foreach ([$now - 1, $now, $now + 1] as $step) {
            if ($step > max(0, $twoFactor->getLastStep()) && hash_equals($totp->at($step * self::PERIOD), $code)) {
                $twoFactor->useStep($step);
                $this->entityManager->flush();

                return true;
            }
        }

        return false;
    }

    private function totp(string $secret, User $user): TOTP
    {
        $totp = TOTP::createFromSecret('' === $secret ? throw new \LogicException('An empty TOTP secret.') : $secret, $this->clock);
        $totp->setLabel($user->getEmail());
        $totp->setIssuer('MenuChef');

        return $totp;
    }
}
