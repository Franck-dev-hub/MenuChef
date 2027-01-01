<?php

declare(strict_types=1);

namespace App\Tests\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

// What an attacker who gets a query through still cannot do.
final class DatabaseAccountTest extends KernelTestCase
{
    #[TestWith(['CREATE TABLE intruder (id INT)'])]
    #[TestWith(['DROP TABLE IF EXISTS doctrine_migration_versions'])]
    #[TestWith(["SELECT 'x' INTO OUTFILE '/tmp/intruder'"])]
    #[TestWith(['SELECT * FROM mysql.global_priv'])]
    public function testTheAccountOfTheAppOnlyTouchesRows(string $sql): void
    {
        // The CI has a single account, which owns its tables.
        if (false === getenv('DATABASE_OWNER_URL')) {
            self::markTestSkipped('This stack has one database account.');
        }

        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/denied/');

        $this->connection()->executeStatement($sql);
    }

    public function testAQueryNeverRunsASecondStatement(): void
    {
        $this->expectException(DriverException::class);

        $this->connection()->executeQuery('SELECT 1; SELECT 2');
    }

    private function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
