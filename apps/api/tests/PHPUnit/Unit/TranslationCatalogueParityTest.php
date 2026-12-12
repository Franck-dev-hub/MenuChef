<?php

declare(strict_types=1);

namespace App\Tests\PHPUnit\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;

final class TranslationCatalogueParityTest extends TestCase
{
    private const string TRANSLATIONS = __DIR__.'/../../../translations';

    /**
     * @return iterable<string, array{string}>
     */
    public static function domains(): iterable
    {
        $files = glob(self::TRANSLATIONS.'/*.yaml') ?: [];
        foreach (array_unique(array_map(static fn (string $file): string => explode('.', basename($file))[0], $files)) as $domain) {
            yield $domain => [$domain];
        }
    }

    #[DataProvider('domains')]
    public function testFrenchAndEnglishHaveTheSameKeys(string $domain): void
    {
        self::assertSame($this->keys($domain, 'en'), $this->keys($domain, 'fr'));
    }

    /**
     * @return list<string>
     */
    private function keys(string $domain, string $locale): array
    {
        $file = self::TRANSLATIONS."/$domain.$locale.yaml";
        self::assertFileExists($file);

        $keys = array_map(strval(...), array_keys((new YamlFileLoader())->load($file, $locale, $domain)->all($domain)));
        sort($keys);

        return $keys;
    }
}
