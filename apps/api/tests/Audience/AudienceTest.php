<?php

declare(strict_types=1);

namespace App\Tests\Audience;

use App\Audience\FeatureInterests;
use App\Entity\FeatureInterest;
use App\Entity\User;
use App\Privacy\PersonalDataExport;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AudienceTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::entityManager()->createQuery('DELETE FROM '.User::class)->execute();
    }

    public function testAVisitorCountsForNothing(): void
    {
        self::assertSame(401, $this->post('recipes', 'view', '/search'));
        self::assertSame(401, $this->post('recipes', 'answer', '/search', true));
        $this->client->request('DELETE', '/api/audience/features/recipes/answer');
        self::assertResponseStatusCodeSame(401);
    }

    public function testAnAccountAnswersOnceWhereverTheQuestionIs(): void
    {
        $this->client->loginUser($this->user('ada'));
        self::assertFalse($this->view('filter', '/search'));
        self::assertFalse($this->view('filter', '/search'));
        self::assertFalse($this->view('filter', '/recipes/:id'));
        self::assertSame(204, $this->post('filter', 'answer', '/recipes/:id', true));
        self::assertSame(204, $this->post('filter', 'answer', '/search', false));
        self::assertTrue($this->view('filter', '/search'));

        $this->client->loginUser($this->user('bob'));
        self::assertFalse($this->view('filter', '/search'));
        self::assertSame(204, $this->post('filter', 'answer', '/search', false));

        $this->client->loginUser($this->user('eve'));
        self::assertFalse($this->view('filter', '/search'));
        self::assertFalse($this->view('map', '/search'));

        self::assertSame([
            'filter' => [
                'views' => 6, 'users' => 3, 'interested' => 1, 'notInterested' => 1, 'rate' => 1 / 3, 'approval' => 0.5,
                'pages' => [
                    '/recipes/:id' => ['views' => 1, 'users' => 1, 'interested' => 1, 'notInterested' => 0, 'rate' => 1.0, 'approval' => 1.0],
                    '/search' => ['views' => 5, 'users' => 3, 'interested' => 0, 'notInterested' => 1, 'rate' => 0.0, 'approval' => 0.0],
                ],
            ],
            'map' => [
                'views' => 1, 'users' => 1, 'interested' => 0, 'notInterested' => 0, 'rate' => 0.0, 'approval' => null,
                'pages' => ['/search' => ['views' => 1, 'users' => 1, 'interested' => 0, 'notInterested' => 0, 'rate' => 0.0, 'approval' => null]],
            ],
        ], self::interests()->summary());
    }

    public function testAnAnswerNeedsAViewOfThatPageFirst(): void
    {
        $this->client->loginUser($this->user('ada'));
        $this->view('filter', '/search');

        self::assertSame(404, $this->post('filter', 'answer', '/elsewhere', true));
    }

    public function testAnAccountUndoesItsOwnAnswerOnly(): void
    {
        foreach (['ada', 'bob'] as $name) {
            $this->client->loginUser($this->user($name));
            $this->view('filter', '/search');
            self::assertSame(204, $this->post('filter', 'answer', '/search', false));
        }

        $this->client->request('DELETE', '/api/audience/features/filter/answer');

        self::assertResponseStatusCodeSame(204);
        self::assertSame(1, self::interests()->summary()['filter']['notInterested']);
        self::assertFalse($this->view('filter', '/search'));
        self::assertSame(204, $this->post('filter', 'answer', '/search', true));
        self::assertSame(1, self::interests()->summary()['filter']['interested']);
    }

    public function testRefusesAnAnswerThatIsNeitherYesNorNo(): void
    {
        $this->client->loginUser($this->user('ada'));
        $this->view('filter', '/search');

        self::assertSame(400, $this->post('filter', 'answer', '/search'));
    }

    #[DataProvider('provideInvalidPages')]
    public function testRefusesAnInvalidPage(string $page): void
    {
        $this->client->loginUser($this->user('ada'));

        self::assertSame(400, $this->post('filter', 'view', $page));
        self::assertSame(400, $this->post('filter', 'answer', $page, true));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidPages(): iterable
    {
        yield 'empty' => [''];
        yield 'not a path' => ['search'];
        yield 'a query' => ['/search?q=ada'];
        yield 'too long' => ['/'.str_repeat('a', 120)];
    }

    public function testAnAccountCannotInventEndlessFeatures(): void
    {
        $ada = $this->user('ada');
        for ($i = 0; $i < 201; ++$i) {
            self::interests()->view($ada, 'feature-'.$i, '/search');
        }
        self::interests()->view($ada, 'feature-0', '/search');

        $summary = self::interests()->summary();
        self::assertCount(200, $summary);
        self::assertSame(201, array_sum(array_column($summary, 'views')));
    }

    public function testTheRowsFollowTheAccount(): void
    {
        $ada = $this->user('ada');
        self::interests()->view($ada, 'filter', '/search');
        self::assertSame(
            [['feature' => 'filter', 'page' => '/search', 'views' => 1, 'interested' => null, 'answeredAt' => null]],
            self::getContainer()->get(PersonalDataExport::class)->of($ada)['featureInterests'],
        );

        self::entityManager()->createQuery('DELETE FROM '.User::class)->execute();

        self::assertSame(0, self::entityManager()->getRepository(FeatureInterest::class)->count());
    }

    private function view(string $feature, string $page): bool
    {
        self::assertSame(200, $this->post($feature, 'view', $page));
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($answer);
        self::assertIsBool($answer['answered']);

        return $answer['answered'];
    }

    private function post(string $feature, string $action, string $page, ?bool $interested = null): int
    {
        $this->client->jsonRequest('POST', '/api/audience/features/'.$feature.'/'.$action, ['page' => $page, 'interested' => $interested]);

        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * @param non-empty-string $name
     */
    private function user(string $name): User
    {
        $user = new User($name.'@example.com', $name);
        self::entityManager()->persist($user);
        self::entityManager()->flush();

        return $user;
    }

    private static function interests(): FeatureInterests
    {
        return self::getContainer()->get(FeatureInterests::class);
    }

    private static function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
