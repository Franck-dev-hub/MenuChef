<?php

declare(strict_types=1);

namespace App\Audience;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Clock\ClockInterface;

/**
 * @phpstan-type Counts array{views: int, users: int, interested: int, notInterested: int, rate: float, approval: float|null}
 */
final readonly class FeatureInterests
{
    // The app names features and pages, so a forged request could invent some: an account stops there.
    private const int MAX_ROWS = 200;

    public function __construct(
        private Connection $connection,
        private ClockInterface $clock,
    ) {
    }

    // Whether the account already answered, from this page or another.
    public function view(User $user, string $feature, string $page): bool
    {
        // One statement: two tabs opened at once would both insert the row.
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO feature_interest (user_id, feature, page, views)
                SELECT CAST(:user AS INT), CAST(:feature AS VARCHAR), CAST(:page AS VARCHAR), 1
                WHERE (SELECT COUNT(*) FROM feature_interest WHERE user_id = :user AND (feature, page) <> (:feature, :page)) < :max
                ON CONFLICT (user_id, feature, page) DO UPDATE SET views = feature_interest.views + 1
                SQL,
            ['user' => $user->getId(), 'feature' => $feature, 'page' => $page, 'max' => self::MAX_ROWS],
            ['user' => Types::INTEGER, 'max' => Types::INTEGER],
        );

        return $this->hasAnswered($user, $feature);
    }

    // Keeps the first answer only. False when the account never saw the feature on this page.
    public function answer(User $user, string $feature, string $page, bool $interested): bool
    {
        if ($this->hasAnswered($user, $feature)) {
            return true;
        }

        return 1 === $this->connection->executeStatement(
            'UPDATE feature_interest SET interested = :interested, answered_at = :now WHERE user_id = :user AND feature = :feature AND page = :page',
            ['interested' => $interested, 'now' => $this->clock->now(), 'user' => $user->getId(), 'feature' => $feature, 'page' => $page],
            ['interested' => Types::BOOLEAN, 'now' => Types::DATETIME_IMMUTABLE, 'user' => Types::INTEGER],
        );
    }

    // Wherever it was given: the account may be asked again.
    public function undo(User $user, string $feature): void
    {
        $this->connection->executeStatement(
            'UPDATE feature_interest SET interested = NULL, answered_at = NULL WHERE user_id = :user AND feature = :feature',
            ['user' => $user->getId(), 'feature' => $feature],
            ['user' => Types::INTEGER],
        );
    }

    /**
     * @return array<string, array{views: int, users: int, interested: int, notInterested: int, rate: float, approval: float|null, pages: array<string, Counts>}> by feature, most wanted first
     */
    public function summary(): array
    {
        // An account counts once per feature, however many pages showed it.
        $counts = 'SUM(views) AS views, COUNT(DISTINCT user_id) AS users,
            COUNT(DISTINCT user_id) FILTER (WHERE interested) AS interested,
            COUNT(DISTINCT user_id) FILTER (WHERE NOT interested) AS not_interested';

        $summary = [];
        foreach ($this->connection->iterateAssociative('SELECT feature, '.$counts.' FROM feature_interest GROUP BY feature ORDER BY interested DESC, feature') as $row) {
            if (\is_string($row['feature'])) {
                $summary[$row['feature']] = [...self::counts($row), 'pages' => []];
            }
        }
        foreach ($this->connection->iterateAssociative('SELECT feature, page, '.$counts.' FROM feature_interest GROUP BY feature, page ORDER BY interested DESC, page') as $row) {
            ['feature' => $feature, 'page' => $page] = $row;
            if (\is_string($feature) && \is_string($page) && isset($summary[$feature])) {
                $summary[$feature]['pages'][$page] = self::counts($row);
            }
        }

        return $summary;
    }

    private function hasAnswered(User $user, string $feature): bool
    {
        return false !== $this->connection->fetchOne(
            'SELECT 1 FROM feature_interest WHERE user_id = :user AND feature = :feature AND answered_at IS NOT NULL LIMIT 1',
            ['user' => $user->getId(), 'feature' => $feature],
            ['user' => Types::INTEGER],
        );
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return Counts
     */
    private static function counts(array $row): array
    {
        $int = static fn (string $key): int => is_numeric($row[$key] ?? null) ? (int) $row[$key] : 0;
        $answers = $int('interested') + $int('not_interested');

        return [
            'views' => $int('views'),
            'users' => $int('users'),
            'interested' => $int('interested'),
            'notInterested' => $int('not_interested'),
            'rate' => (float) ($int('interested') / max(1, $int('users'))),
            // Among the answers only: silence is neither a yes nor a no.
            'approval' => 0 === $answers ? null : (float) ($int('interested') / $answers),
        ];
    }
}
