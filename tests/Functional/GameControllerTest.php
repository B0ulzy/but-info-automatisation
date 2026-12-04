<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Ces tests s'appuient sur les fixtures (src/DataFixtures/AppFixtures.php) chargées dans la base de test.
 */
class GameControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testIndexListsAllGames(): void
    {
        $crawler = $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Catalogue des jeux');
        $this->assertCount(10, $crawler->filter('.games li'));
    }

    public function testIndexFiltersByPlayerCount(): void
    {
        $crawler = $this->client->request('GET', '/?players=12');

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $crawler->filter('.games li'));
        $this->assertSelectorTextContains('.games', 'Time\'s Up');
    }

    public function testShowDisplaysGameAndReviews(): void
    {
        $crawler = $this->client->request('GET', $this->gameUrl('Catan'));

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Catan');
        $this->assertSelectorTextContains('.meta', '1 h 15');
        $this->assertCount(3, $crawler->filter('blockquote'));
    }

    public function testNewGamePageIsDisplayed(): void
    {
        $this->client->request('GET', '/games/new');

        $this->assertResponseIsSuccessful();
    }

    public function testEditGamePageIsDisplayed(): void
    {
        $this->client->request('GET', $this->gameUrl('Catan').'/edit');

        $this->assertResponseIsSuccessful();
    }

    public function testNewGameFormRejectsInvalidData(): void
    {
        $this->client->request('GET', '/games/new');
        $this->client->submitForm('Enregistrer', $this->validGameData([
            'game[name]' => '',
            'game[minPlayers]' => 5,
            'game[maxPlayers]' => 2,
        ]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'Cette valeur ne doit pas être vide.');
        $this->assertSelectorTextContains('form', 'Le nombre minimum de joueurs doit être inférieur ou égal au nombre maximum.');
    }

    public function testNewGameFormCreatesGame(): void
    {
        $this->client->request('GET', '/games/new');
        $this->client->submitForm('Enregistrer', $this->validGameData());

        $this->assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'Skyjo');
        $this->assertSelectorTextContains('.flash', 'Le jeu a été ajouté.');
    }

    public function testEditGameFormUpdatesGame(): void
    {
        $this->client->request('GET', $this->gameUrl('Azul').'/edit');
        $this->client->submitForm('Enregistrer', ['game[name]' => 'Azul : Pavillon d\'été']);

        $this->assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'Azul : Pavillon d\'été');
    }

    public function testAddingAReviewUpdatesTheAverageRating(): void
    {
        $this->client->request('GET', $this->gameUrl('Codenames'));
        $this->assertSelectorTextContains('.rating', 'Pas encore d\'avis.');

        $this->client->submitForm('Publier l\'avis', [
            'review[rating]' => 4,
            'review[comment]' => 'Très drôle à plusieurs.',
        ]);

        $this->assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.rating', 'Note moyenne : 4,0 / 5');
        $this->assertSelectorTextContains('blockquote', 'Très drôle à plusieurs.');
    }

    public function testReviewFormRejectsAnOutOfRangeRating(): void
    {
        $this->client->request('GET', $this->gameUrl('Codenames'));
        $this->client->submitForm('Publier l\'avis', [
            'review[rating]' => 6,
            'review[comment]' => 'Note impossible.',
        ]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.rating', 'Pas encore d\'avis.');
    }

    private function gameUrl(string $name): string
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['name' => $name]);

        return '/games/'.$game?->getId();
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function validGameData(array $overrides = []): array
    {
        $category = $this->entityManager()->getRepository(Category::class)->findOneBy(['name' => 'Famille']);

        return array_merge([
            'game[name]' => 'Skyjo',
            'game[description]' => 'Un jeu de cartes rapide où il faut obtenir le moins de points possible.',
            'game[category]' => $category?->getId(),
            'game[minPlayers]' => 2,
            'game[maxPlayers]' => 8,
            'game[durationMinutes]' => 30,
            'game[minAge]' => 8,
        ], $overrides);
    }

    private function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
