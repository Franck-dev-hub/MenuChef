<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\SecurityEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Writes the security events, and forgets those older than RETENTION: an IP is personal data.
 */
final readonly class SecurityLog
{
    public const string LOGIN_FAILED = 'login_failed';
    public const string LOGIN_THROTTLED = 'login_throttled';
    public const string LOGIN_SUSPENDED = 'login_suspended';
    public const string CODE_FAILED = 'two_factor_failed';
    public const string TWO_FACTOR_ON = 'two_factor_on';
    public const string TWO_FACTOR_OFF = 'two_factor_off';
    public const string RESET_ASKED = 'password_reset_asked';
    public const string RESET_DONE = 'password_reset_done';
    public const string PASSWORD_CHANGED = 'password_changed';
    public const string EMAIL_CHANGE_ASKED = 'email_change_asked';
    public const string EMAIL_CHANGED = 'email_changed';
    public const string EMAIL_VERIFIED = 'email_verified';
    public const string ACCOUNT_DELETED = 'account_deleted';
    public const string ACCOUNT_PAUSED = 'account_paused';
    public const string DELETION_ASKED = 'account_deletion_asked';
    public const string DELETION_CANCELLED = 'account_deletion_cancelled';
    public const string DATA_EXPORTED = 'data_exported';
    public const string DEVICE_SIGNED_OUT = 'device_signed_out';
    public const string EXTERNAL_LOGIN_ADDED = 'external_login_added';
    public const string EXTERNAL_LOGIN_REMOVED = 'external_login_removed';
    private const string RETENTION = '-90 days';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private RequestStack $requests,
    ) {
    }

    // $ip null takes the request's: a purge passes '', the request that woke it is someone else's.
    public function record(string $type, string $email, ?string $ip = null): void
    {
        $ip ??= $this->requests->getMainRequest()?->getClientIp() ?? '';
        $this->entityManager->persist(new SecurityEvent($type, mb_substr(mb_strtolower(trim($email)), 0, 180), mb_substr($ip, 0, 45)));
        $this->entityManager->flush();
        $this->entityManager->createQuery('DELETE FROM '.SecurityEvent::class.' e WHERE e.at < :limit')
            ->setParameter('limit', new \DateTimeImmutable(self::RETENTION))
            ->execute();
    }
}
