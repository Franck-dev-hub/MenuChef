<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

// The right password of an account with 2FA, with no code or a wrong one.
final class CodeRefused extends AuthenticationException
{
    public const string REQUIRED = 'code_required';
    public const string INVALID = 'invalid_code';

    public function __construct(private readonly string $reason)
    {
        parent::__construct($reason);
    }

    public function getMessageKey(): string
    {
        return $this->reason;
    }
}
