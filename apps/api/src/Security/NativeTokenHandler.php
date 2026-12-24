<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final readonly class NativeTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private NativeTokens $tokens)
    {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $user = $this->tokens->resolve($accessToken) ?? throw new BadCredentialsException('Unknown or expired token.');

        return new UserBadge($user->getUserIdentifier(), static fn () => $user);
    }
}
