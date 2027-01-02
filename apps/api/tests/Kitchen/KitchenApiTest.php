<?php

declare(strict_types=1);

namespace App\Tests\Kitchen;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class KitchenApiTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::getContainer()->get(EntityManagerInterface::class)->createQuery('DELETE FROM '.User::class)->execute();
    }

    #[DataProvider('routes')]
    public function testAVisitorIsTurnedAway(string $method, string $path): void
    {
        $this->client->request($method, $path);

        self::assertResponseStatusCodeSame(401);
    }

    public static function routes(): iterable
    {
        yield 'recipes' => ['GET', '/api/recipes'];
        yield 'week' => ['GET', '/api/week'];
        yield 'fridge' => ['GET', '/api/fridge'];
        yield 'shopping' => ['GET', '/api/shopping'];
    }

    public function testARecipeIsWrittenReadAndDeletedByItsOwner(): void
    {
        $this->client->loginUser($this->account('ada'));
        $id = $this->createRecipe();

        $this->send('PUT', '/api/recipes/'.$id, ['name' => 'Curry doux', 'servings' => 2, 'ingredients' => [], 'steps' => ['Mélanger.']]);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/recipes/'.$id);
        self::assertSame(['Mélanger.'], $this->json()['steps']);

        $this->client->request('DELETE', '/api/recipes/'.$id);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/recipes');
        self::assertSame([], $this->json());
    }

    public function testAnInvalidRecipeNamesItsFields(): void
    {
        $this->client->loginUser($this->account('ada'));

        $this->send('POST', '/api/recipes', ['name' => '', 'servings' => 0, 'ingredients' => [['name' => 'Sel', 'quantity' => -1]]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['name' => 'required', 'servings' => 'invalid', 'ingredients.0' => 'invalid_quantity'], $this->json()['errors']);
    }

    public function testAnotherAccountSeesNoneOfIt(): void
    {
        $this->client->loginUser($this->account('ada'));
        $id = $this->createRecipe();
        $this->send('POST', '/api/fridge', ['name' => 'Lait', 'quantity' => 1, 'unit' => 'l']);
        $item = $this->json()['id'];

        $this->client->loginUser($this->account('bob'));
        foreach ([['GET', '/api/recipes/'.$id], ['PUT', '/api/recipes/'.$id], ['DELETE', '/api/recipes/'.$id], ['PUT', '/api/week/'.$id], ['PUT', '/api/fridge/'.$item], ['DELETE', '/api/fridge/'.$item]] as [$method, $path]) {
            $this->send($method, $path, ['name' => 'X', 'servings' => 2, 'quantity' => 1, 'unit' => 'g']);
            self::assertResponseStatusCodeSame(404, $method.' '.$path);
        }
        $this->client->request('GET', '/api/recipes');
        self::assertSame([], $this->json());
    }

    public function testTheWeekBecomesAShoppingListAndABuyFillsTheFridge(): void
    {
        $this->client->loginUser($this->account('ada'));
        $id = $this->createRecipe();
        $this->send('POST', '/api/fridge', ['name' => 'Lait de coco', 'quantity' => 100, 'unit' => 'ml']);

        $this->send('PUT', '/api/week/'.$id, ['servings' => 8]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/shopping');
        $list = $this->json();
        self::assertSame(1, $list['recipes']);
        self::assertEquals([['name' => 'Lait de coco', 'quantity' => 700, 'unit' => 'ml', 'inFridge' => ['quantity' => 100, 'unit' => 'ml']]], $list['items']);

        $this->send('POST', '/api/shopping/bought', ['name' => 'Lait de coco', 'quantity' => 700, 'unit' => 'ml']);
        $this->client->request('GET', '/api/shopping');
        self::assertSame([], $this->json()['items']);
        $this->client->request('GET', '/api/fridge');
        self::assertEquals([['id' => $this->json()[0]['id'], 'name' => 'Lait de coco', 'quantity' => 800, 'unit' => 'ml']], $this->json());
    }

    private function createRecipe(): int
    {
        $this->send('POST', '/api/recipes', ['name' => 'Curry', 'servings' => 4, 'ingredients' => [['name' => 'Lait de coco', 'quantity' => 400, 'unit' => 'ml']], 'steps' => []]);
        self::assertResponseStatusCodeSame(201);
        $id = $this->json()['id'];
        self::assertIsInt($id);

        return $id;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function send(string $method, string $path, array $body): void
    {
        $this->client->request($method, $path, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function json(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);

        return $data;
    }

    private function account(string $name): User
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $user = new User($name.'@example.com', $name);
        $user->verifyEmail();
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
