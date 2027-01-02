<?php

declare(strict_types=1);

namespace App\Admin\Log;

use App\Security\SecurityLog;
use Twig\Attribute\AsTwigFunction;

final readonly class SecurityEventLabels
{
    private const array LABELS = [
        SecurityLog::LOGIN_FAILED => ['Failed login', 'warning'],
        SecurityLog::LOGIN_THROTTLED => ['Too many tries', 'danger'],
        SecurityLog::LOGIN_SUSPENDED => ['Suspended login', 'danger'],
        SecurityLog::CODE_FAILED => ['Wrong 2FA code', 'warning'],
        SecurityLog::TWO_FACTOR_ON => ['2FA turned on', 'success'],
        SecurityLog::TWO_FACTOR_OFF => ['2FA turned off', 'warning'],
        SecurityLog::RESET_ASKED => ['Reset asked', 'accent'],
        SecurityLog::RESET_DONE => ['Reset done', 'success'],
        SecurityLog::PASSWORD_CHANGED => ['Password changed', 'accent'],
        SecurityLog::EMAIL_CHANGE_ASKED => ['Email change asked', 'accent'],
        SecurityLog::EMAIL_CHANGED => ['Email changed', 'accent'],
        SecurityLog::EMAIL_VERIFIED => ['Email verified', 'success'],
        SecurityLog::EXTERNAL_LOGIN_ADDED => ['Sign-in added', 'accent'],
        SecurityLog::EXTERNAL_LOGIN_REMOVED => ['Sign-in removed', 'accent'],
        SecurityLog::ACCOUNT_DELETED => ['Account deleted', 'danger'],
        SecurityLog::ACCOUNT_PAUSED => ['Account paused', 'neutral'],
        SecurityLog::DELETION_ASKED => ['Deletion asked', 'warning'],
        SecurityLog::DELETION_CANCELLED => ['Deletion cancelled', 'success'],
        SecurityLog::DATA_EXPORTED => ['Data exported', 'neutral'],
        SecurityLog::DEVICE_SIGNED_OUT => ['Device signed out', 'neutral'],
    ];

    /**
     * @return array{label: string, tone: string} the type itself for one a project added
     */
    #[AsTwigFunction('admin_event')]
    public function of(string $type): array
    {
        [$label, $tone] = self::LABELS[$type] ?? [$type, 'neutral'];

        return ['label' => $label, 'tone' => $tone];
    }

    /**
     * @param list<string> $types
     *
     * @return array<string, string> labels by type, sorted
     */
    public function choices(array $types): array
    {
        $choices = [];
        foreach ($types as $type) {
            $choices[$type] = $this->of($type)['label'];
        }
        asort($choices);

        return $choices;
    }
}
