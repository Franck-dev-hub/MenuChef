<?php

declare(strict_types=1);

namespace App\Admin;

use Composer\Semver\Semver;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The known vulnerabilities of the PHP packages installed, from Packagist's advisory database.
 * Only package names leave the server. The web app's packages are audited by CI.
 */
final readonly class Advisories
{
    public const array SEVERITIES = ['critical', 'high', 'medium', 'low', 'unknown'];
    private const string API = '/api/security-advisories/';

    public function __construct(
        private HttpClientInterface $packagistClient,
        private CacheItemPoolInterface $cache,
        #[Autowire('%kernel.project_dir%/composer.lock')] private string $lock,
    ) {
    }

    /**
     * Worst first, null when Packagist could not be reached.
     *
     * @return list<array{package: string, version: string, title: string, cve: string|null, link: string|null, severity: string}>|null
     */
    public function found(): ?array
    {
        $installed = $this->installed();
        $item = $this->item($installed);
        if (!$item->isHit()) {
            try {
                $data = $this->packagistClient->request('POST', self::API, ['body' => ['packages' => array_keys($installed)], 'timeout' => 5])->toArray();
                // A day: the list changes with a deploy or a new advisory, never by the minute.
                $item->set($data)->expiresAfter(86400);
            } catch (\Throwable) {
                // Kept a while too: each page would wait for the timeout.
                $item->set(null)->expiresAfter(300);
            }
            $this->cache->save($item);
        }

        return self::matching($item->get(), $installed);
    }

    /**
     * The same without asking Packagist: null until found() did.
     *
     * @return list<array{package: string, version: string, title: string, cve: string|null, link: string|null, severity: string}>|null
     */
    public function known(): ?array
    {
        $installed = $this->installed();

        return self::matching($this->item($installed)->get(), $installed);
    }

    /**
     * @param array<string, string> $installed
     */
    private function item(array $installed): CacheItemInterface
    {
        return $this->cache->getItem('admin.advisories.'.md5((string) json_encode(array_keys($installed))));
    }

    /**
     * @param array<string, string> $installed
     *
     * @return list<array{package: string, version: string, title: string, cve: string|null, link: string|null, severity: string}>|null
     */
    private static function matching(mixed $data, array $installed): ?array
    {
        if (!\is_array($data)) {
            return null;
        }
        $found = [];
        foreach (\is_array($data['advisories'] ?? null) ? $data['advisories'] : [] as $package => $advisories) {
            $version = $installed[$package] ?? null;
            foreach (\is_array($advisories) ? $advisories : [] as $advisory) {
                $text = static fn (string $key): ?string => \is_array($advisory) && \is_string($advisory[$key] ?? null) ? $advisory[$key] : null;
                if (null === $version || !self::affects($version, $text('affectedVersions') ?? '')) {
                    continue;
                }
                $severity = strtolower($text('severity') ?? '');
                $link = $text('link');
                $found[] = [
                    'package' => (string) $package,
                    'version' => $version,
                    'title' => $text('title') ?? '',
                    'cve' => $text('cve'),
                    // Shown as a link: only a web address, never a script.
                    'link' => null !== $link && str_starts_with($link, 'https://') ? $link : null,
                    'severity' => \in_array($severity, self::SEVERITIES, true) ? $severity : 'unknown',
                ];
            }
        }
        usort($found, static fn (array $a, array $b): int => array_search($a['severity'], self::SEVERITIES, true) <=> array_search($b['severity'], self::SEVERITIES, true));

        return $found;
    }

    /**
     * @return array<string, string> package => version, the packages the app runs with
     */
    private function installed(): array
    {
        $lock = json_decode((string) @file_get_contents($this->lock), true);
        $installed = [];
        foreach (\is_array($lock) && \is_array($lock['packages'] ?? null) ? $lock['packages'] : [] as $package) {
            if (\is_array($package) && \is_string($package['name'] ?? null) && \is_string($package['version'] ?? null)) {
                $installed[$package['name']] = $package['version'];
            }
        }

        return $installed;
    }

    private static function affects(string $version, string $constraint): bool
    {
        try {
            return '' !== $constraint && Semver::satisfies($version, $constraint);
        } catch (\UnexpectedValueException) {
            // A dev branch has no version to compare.
            return false;
        }
    }
}
