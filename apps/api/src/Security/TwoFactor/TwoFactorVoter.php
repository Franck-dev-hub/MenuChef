<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * An admin with 2FA on: an admin account takes every account, a stolen password must not do.
 *
 * @extends Voter<string, mixed>
 */
final class TwoFactorVoter extends Voter
{
    public const string ADMIN = 'ADMIN_WITH_TWO_FACTOR';

    public function __construct(
        private readonly AccessDecisionManagerInterface $decisions,
        private readonly TwoFactorCodes $codes,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ADMIN === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && $this->decisions->decide($token, ['ROLE_ADMIN']) && $this->codes->isOn($user);
    }
}
