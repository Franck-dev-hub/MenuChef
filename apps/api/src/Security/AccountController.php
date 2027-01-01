<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// One's own account: password, email, username, avatar and language.
final readonly class AccountController
{
    // The same list as AVATAR_HUES in the front end's core/account/avatar-hues.ts.
    private const array HUES = ['red', 'orange', 'amber', 'green', 'teal', 'blue', 'violet', 'pink'];

    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private PasswordRules $passwords,
        private EmailRules $emails,
        private UsernameRules $usernames,
        private EmailChangeLinks $links,
        private IdentityCheck $identity,
        private SessionKeeper $keeper,
        private SecurityMails $mails,
        private SecurityLog $log,
        private AccountLanguage $languages,
        private RateLimiterFactoryInterface $usernameCheckLimiter,
    ) {
    }

    // Asked while typing: its own, looser limit, so a few keystrokes do not use up the changes.
    #[Route('/api/auth/account/username', name: 'account_username_check', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function checkUsername(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->usernameCheckLimiter->create('user:'.$user->getId())->consume()->isAccepted()) {
            return IdentityCheck::tooMany();
        }

        return new JsonResponse(['error' => $this->usernameError($user, UsernameRules::normalise($request->query->get('username')))]);
    }

    // No password asked: the email still logs in, so a lost username locks no one out.
    #[Route('/api/auth/account/username', name: 'account_username', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function username(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->identity->allowed($user)) {
            return IdentityCheck::tooMany();
        }
        $username = UsernameRules::normalise($request->toArray()['username'] ?? null);
        $error = $this->usernameError($user, $username);
        if (null !== $error || '' === $username) {
            return new JsonResponse(['errors' => ['username' => $error ?? 'invalid']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->rename($username);
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['errors' => ['username' => 'taken']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse(AuthController::describe($user));
    }

    #[Route('/api/auth/account/avatar', name: 'account_avatar', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function avatar(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $hue = $request->toArray()['hue'] ?? null;
        // A named hue, or the account's own colour as #rrggbb.
        if (null !== $hue && !\in_array($hue, self::HUES, true) && (!\is_string($hue) || 1 !== preg_match('/^#[0-9a-f]{6}$/', $hue))) {
            return new JsonResponse(['error' => 'invalid_hue'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->setAvatarHue($hue);
        $this->entityManager->flush();

        return new JsonResponse(AuthController::describe($user));
    }

    // No password asked, as for the avatar: the language changes nothing about the account's safety.
    #[Route('/api/auth/account/language', name: 'account_language', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function language(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $language = $this->languages->known($request->toArray()['language'] ?? null);
        if (null === $language) {
            return new JsonResponse(['error' => 'invalid_language'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->setLanguage($language);
        $this->entityManager->flush();

        return new JsonResponse(AuthController::describe($user));
    }

    // A new password ends every other session: this one is signed in again, or gets a new token.
    #[Route('/api/auth/account/password', name: 'account_password', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function password(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->identity->allowed($user)) {
            return IdentityCheck::tooMany();
        }
        $body = $request->toArray();
        if (!$this->hasher->isPasswordValid($user, IdentityCheck::text($body, 'current'))) {
            return new JsonResponse(['error' => 'invalid_password'], Response::HTTP_BAD_REQUEST);
        }
        $password = IdentityCheck::text($body, 'password');
        $error = $this->passwords->check($password, $user->getEmail(), $user->getUsername());
        if (null !== $error) {
            return new JsonResponse(['errors' => ['password' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->flush();
        $this->log->record(SecurityLog::PASSWORD_CHANGED, $user->getEmail());
        $this->mails->passwordChanged($user);

        $token = $this->keeper->keep($user, $request);

        return null === $token ? new JsonResponse(null, Response::HTTP_NO_CONTENT) : new JsonResponse(['token' => $token]);
    }

    // The password, and the code once 2FA is on: a session left open cannot move the account.
    #[Route('/api/auth/account/email', name: 'account_email', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function email(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $body = $request->toArray();
        $refused = $this->identity->refusal($user, $body);
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        $email = EmailRules::normalise($body['email'] ?? null);
        $error = $email === $user->getEmail() ? 'same' : $this->emails->check($email);
        if (null !== $error) {
            return new JsonResponse(['errors' => ['email' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->links->send($user, $email, MailLanguage::of($body));
        $this->log->record(SecurityLog::EMAIL_CHANGE_ASKED, $user->getEmail());

        return new JsonResponse(null, Response::HTTP_ACCEPTED);
    }

    // Opened from the mailed link, signed in or not: the email is the login, so every session ends.
    #[Route('/api/auth/email/confirm', name: 'account_email_confirm', methods: ['POST'])]
    public function confirmEmail(Request $request): JsonResponse
    {
        $body = $request->toArray();
        $current = EmailRules::normalise($body['current'] ?? null);
        $email = EmailRules::normalise($body['email'] ?? null);
        $expires = \is_int($body['expires'] ?? null) ? $body['expires'] : 0;
        $user = $this->users->findOneByEmail($current);
        if ('' === $email || !$user instanceof User || !$this->links->isValid($user, $email, $expires, IdentityCheck::text($body, 'hash'))) {
            return new JsonResponse(['error' => 'invalid_link'], Response::HTTP_BAD_REQUEST);
        }
        if (null !== $this->emails->check($email)) {
            return new JsonResponse(['error' => 'taken'], Response::HTTP_CONFLICT);
        }

        $user->changeEmail($email);
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['error' => 'taken'], Response::HTTP_CONFLICT);
        }
        $this->log->record(SecurityLog::EMAIL_CHANGED, $email);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return 'invalid'|'taken'|'same'|null
     */
    private function usernameError(User $user, string $username): ?string
    {
        return $username === $user->getUsername() ? 'same' : $this->usernames->check($username);
    }
}
