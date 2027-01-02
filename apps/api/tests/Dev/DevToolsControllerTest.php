<?php

declare(strict_types=1);

namespace App\Tests\Dev;

use App\Dev\DevAccount;
use App\Dev\DevAccounts;
use App\Dev\DevLink;
use App\Dev\DevLinkIcon;
use App\Dev\DevToolsController;
use App\Dev\GitCheckout;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DevToolsControllerTest extends WebTestCase
{
    public function testItListsTheLinksByNameAndTheAccounts(): void
    {
        $accounts = new class implements DevAccounts {
            public function all(): array
            {
                return [new DevAccount('admin', true), new DevAccount('user', false)];
            }
        };
        $answer = (new DevToolsController(new GitCheckout('/nowhere'), [self::link('phpMyAdmin', '/b'), self::link('Mailpit', '/a')], [$accounts, $accounts]))();

        self::assertJsonStringEqualsJsonString(
            '{"branch":null,"commit":null,"links":[{"label":"Mailpit","path":"/a","icon":"link"},{"label":"phpMyAdmin","path":"/b","icon":"link"}],"accounts":[{"username":"admin","admin":true},{"username":"user","admin":false},{"username":"admin","admin":true},{"username":"user","admin":false}]}',
            (string) $answer->getContent(),
        );
    }

    // The test environment stands for any other than dev.
    public function testTheRouteExistsInDevOnly(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/_dev/tools');

        self::assertResponseStatusCodeSame(404);
    }

    private static function link(string $label, string $path): DevLink
    {
        return new readonly class($label, $path) implements DevLink {
            public function __construct(private string $label, private string $path)
            {
            }

            public function label(): string
            {
                return $this->label;
            }

            public function path(): string
            {
                return $this->path;
            }

            public function icon(): DevLinkIcon
            {
                return DevLinkIcon::Link;
            }
        };
    }
}
