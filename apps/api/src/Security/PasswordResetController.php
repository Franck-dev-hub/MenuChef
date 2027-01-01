<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Http\ClientNetwork;
use App\Repository\UserRepository;
use App\Security\External\ExternalLogins;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth/password')]
final readonly class PasswordResetController
{
    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private PasswordRules $rules,
        private PasswordResetLinks $links,
        private SecurityLog $log,
        private RateLimiterFactoryInterface $passwordResetLimiter,
        private SecurityMails $mails,
        private Security $security,
        private ExternalLogins $logins,
    ) {
    }

    // The same answer whether the email has an account or not, so it tells no one who signed up.
    #[Route('/forgot', name: 'auth_password_forgot', methods: ['POST'])]
    public function forgot(Request $request): JsonResponse
    {
        $body = $request->toArray();
        $email = mb_strtolower(trim(\is_string($body['email'] ?? null) ? $body['email'] : ''));
        // Checked before the limits: an empty or broken address must not use up a try.
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse(['errors' => ['email' => 'invalid']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        foreach (['ip:'.ClientNetwork::of($request), 'email:'.$email] as $key) {
            if (!$this->passwordResetLimiter->create($key)->consume()->isAccepted()) {
                return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS);
            }
        }

        $this->log->record(SecurityLog::RESET_ASKED, $email);
        $user = $this->users->findOneByEmail($email);
        // A suspended account gets no link: a new password would not lift the suspension anyway.
        if ($user instanceof User && !$user->isSuspended()) {
            $this->links->send($user, MailLanguage::of($body));
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/reset', name: 'auth_password_reset', methods: ['POST'])]
    public function reset(Request $request): JsonResponse
    {
        $body = $request->toArray();
        $user = $this->users->findOneByEmail(\is_string($body['email'] ?? null) ? $body['email'] : '');
        $expires = \is_int($body['expires'] ?? null) ? $body['expires'] : 0;
        $hash = \is_string($body['hash'] ?? null) ? $body['hash'] : '';
        $password = \is_string($body['password'] ?? null) ? $body['password'] : '';
        if (!$user instanceof User || !$this->links->isValid($user, $expires, $hash)) {
            return new JsonResponse(['error' => 'invalid_link'], Response::HTTP_BAD_REQUEST);
        }
        $error = $this->rules->check($password, $user->getUserIdentifier(), $user->getUsername());
        if (null !== $error) {
            return new JsonResponse(['errors' => ['password' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Whoever stole the old password may have linked an outside account of theirs. A first password replaces none.
        $removed = IdentityCheck::hasPassword($user) ? $this->logins->clear($user) : [];
        // A new hash also ends the other sessions and remember-me cookies: both are tied to it.
        $user->setPassword($this->hasher->hashPassword($user, $password));
        // The link came by mail: the owner takes back an account opened by someone else.
        $user->verifyEmail();
        $this->entityManager->flush();
        $this->log->record(SecurityLog::RESET_DONE, $user->getEmail());
        $this->logins->announceRemoved($user, ...$removed);
        $this->mails->passwordChanged($user);
        // This session is saved again with the new hash: it would outlive the others.
        if ($this->security->getUser() === $user) {
            $this->security->logout(false);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
