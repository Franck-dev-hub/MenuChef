<?php

declare(strict_types=1);

namespace App\Admin;

use Doctrine\Migrations\DependencyFactory;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Kernel;

/** What the Health page reads: only facts the API can measure itself. */
final readonly class Health
{
    public const string LAST_MAIL = 'admin.last_mail_sent';

    public function __construct(
        #[Autowire(service: 'doctrine.migrations.dependency_factory')] private DependencyFactory $migrations,
        private CacheItemPoolInterface $cache,
        #[Autowire('%kernel.project_dir%/var')] private string $var,
        #[Autowire(param: 'kernel.environment')] private string $environment,
        private Maintenance $maintenance,
    ) {
    }

    /**
     * @return list<array{label: string, value: string, ok: bool|null}> ok null when it only informs
     */
    public function checks(): array
    {
        $pending = \count($this->migrations->getMigrationStatusCalculator()->getNewMigrations());
        $free = disk_free_space($this->var);
        $total = disk_total_space($this->var);
        $lastMail = $this->cache->getItem(self::LAST_MAIL)->get();

        return [
            ['label' => 'Environment', 'value' => $this->environment, 'ok' => null],
            ['label' => 'PHP', 'value' => \PHP_VERSION, 'ok' => null],
            ['label' => 'Symfony', 'value' => Kernel::VERSION, 'ok' => null],
            ['label' => 'Migrations waiting', 'value' => (string) $pending, 'ok' => 0 === $pending],
            [
                'label' => 'Free disk',
                'value' => false === $free || false === $total ? 'unknown' : \sprintf('%.1f GB of %.1f GB', $free / 1e9, $total / 1e9),
                // Under a tenth left, logs and uploads soon fail.
                'ok' => false === $free || false === $total ? null : $free / $total > 0.1,
            ],
            ['label' => 'Last mail sent', 'value' => \is_string($lastMail) ? $lastMail : 'none known', 'ok' => null],
            ['label' => 'Maintenance', 'value' => $this->maintenance->isOn() ? 'on' : 'off', 'ok' => null],
        ];
    }
}
