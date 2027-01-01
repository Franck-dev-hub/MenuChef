<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'uniq_app_user_email', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_app_user_username', columns: ['username'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $suspendedAt = null;

    // Set by the account itself, unlike suspendedAt: its next login takes it back.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $pausedAt = null;

    // While null, the login refuses the account and the purge ends up deleting it.
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $emailVerifiedAt = null;

    // Null keeps the accent: the front end holds the list of hues.
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $avatarHue = null;

    // Null keeps the language of the page: an account made before it was kept has none.
    #[ORM\Column(length: 12, nullable: true)]
    private ?string $language = null;

    // Sessions, remember-me cookies and app tokens are signed on it: a new stamp ends them all.
    #[ORM\Column(length: 32)]
    private string $sessionStamp;

    /**
     * @param non-empty-string $email    stored lowercase
     * @param non-empty-string $username stored lowercase, shown in the account panel
     */
    public function __construct(
        #[ORM\Column(length: 180)]
        private string $email,
        #[ORM\Column(length: 30)]
        private string $username,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->sessionStamp = bin2hex(random_bytes(16));
    }

    /**
     * @param non-empty-string $email stored lowercase
     */
    public function changeEmail(string $email): void
    {
        $this->email = $email;
        $this->endSessions();
    }

    public function getEmailVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt instanceof \DateTimeImmutable;
    }

    public function verifyEmail(): void
    {
        $this->emailVerifiedAt ??= new \DateTimeImmutable();
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * @param non-empty-string $username stored lowercase
     */
    public function rename(string $username): void
    {
        $this->username = $username;
    }

    public function getAvatarHue(): ?string
    {
        return $this->avatarHue;
    }

    public function setAvatarHue(?string $hue): void
    {
        $this->avatarHue = $hue;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): void
    {
        $this->language = $language;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return non-empty-string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function recordLogin(): void
    {
        $this->lastLoginAt = new \DateTimeImmutable();
    }

    public function getSuspendedAt(): ?\DateTimeImmutable
    {
        return $this->suspendedAt;
    }

    public function isSuspended(): bool
    {
        return $this->suspendedAt instanceof \DateTimeImmutable;
    }

    public function suspend(): void
    {
        $this->suspendedAt = new \DateTimeImmutable();
        $this->endSessions();
    }

    public function reactivate(): void
    {
        $this->suspendedAt = null;
    }

    public function getPausedAt(): ?\DateTimeImmutable
    {
        return $this->pausedAt;
    }

    public function isPaused(): bool
    {
        return $this->pausedAt instanceof \DateTimeImmutable;
    }

    public function pause(): void
    {
        $this->pausedAt = new \DateTimeImmutable();
        $this->endSessions();
    }

    public function resume(): void
    {
        $this->pausedAt = null;
    }

    public function getSessionStamp(): string
    {
        return $this->sessionStamp;
    }

    public function endSessions(): void
    {
        $this->sessionStamp = bin2hex(random_bytes(16));
    }

    // $this is the session's copy, whose password __serialize swapped for a checksum.
    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self
            && $user->email === $this->email
            && $user->sessionStamp === $this->sessionStamp
            && \in_array($this->password, [$user->password, hash('crc32c', $user->password)], true)
            && $user->getRoles() === $this->getRoles();
    }

    // The session stores a hash of the password, never the password hash itself.
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }
}
