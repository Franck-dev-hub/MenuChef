<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// The language kept on an account, among the project's: one it dropped since counts as none.
final readonly class AccountLanguage
{
    /**
     * @param list<string> $languages
     */
    public function __construct(
        #[Autowire(param: 'app.languages')] private array $languages,
    ) {
    }

    public function known(mixed $language): ?string
    {
        return \is_string($language) && \in_array($language, $this->languages, true) ? $language : null;
    }

    // A mail goes in the account's language, else in the one of the page that caused it.
    public function of(User $user, string $otherwise): string
    {
        return $this->known($user->getLanguage()) ?? $otherwise;
    }
}
