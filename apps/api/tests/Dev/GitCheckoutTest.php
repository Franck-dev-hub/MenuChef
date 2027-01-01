<?php

declare(strict_types=1);

namespace App\Tests\Dev;

use App\Dev\GitCheckout;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class GitCheckoutTest extends TestCase
{
    private const string OLD = '1111111111111111111111111111111111111111';
    private const string LAST = 'abcdef0123456789abcdef0123456789abcdef01';

    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/git-checkout-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->folder);
    }

    public function testItReadsTheBranchAndTheLastCommit(): void
    {
        $this->write("ref: refs/heads/feature/x\n");
        $git = new GitCheckout($this->folder);

        self::assertSame('feature/x', $git->branch());
        self::assertSame('abcdef0', $git->commit());

        // The same service sees a switch of branch: the stack does not restart.
        $this->write("ref: refs/heads/main\n");
        self::assertSame('main', $git->branch());
    }

    public function testADetachedHeadHasNoBranch(): void
    {
        $this->write(self::LAST."\n");
        $git = new GitCheckout($this->folder);

        self::assertNull($git->branch());
        self::assertSame('abcdef0', $git->commit());
    }

    public function testWithoutAGitFolderItKnowsNothing(): void
    {
        $git = new GitCheckout($this->folder);

        self::assertNull($git->branch());
        self::assertNull($git->commit());
    }

    private function write(string $head): void
    {
        $files = new Filesystem();
        $files->dumpFile($this->folder.'/HEAD', $head);
        $files->dumpFile($this->folder.'/logs/HEAD', self::line(str_repeat('0', 40), self::OLD).self::line(self::OLD, self::LAST));
    }

    private static function line(string $from, string $to): string
    {
        return $from.' '.$to." Ada <ada@example.com> 1767225600 +0000\tcommit: Test\n";
    }
}
