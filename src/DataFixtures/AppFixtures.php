<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Game;
use App\Entity\Review;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    private const CATEGORIES = ['Stratégie', 'Famille', 'Ambiance'];

    // Nom, catégorie, joueurs min, joueurs max, durée (min), âge min, description
    private const GAMES = [
        ['Catan', 'Stratégie', 3, 4, 75, 10, 'Colonisez une île en échangeant des ressources avec les autres joueurs.'],
        ['7 Wonders', 'Stratégie', 3, 7, 30, 10, 'Développez une cité antique en trois âges grâce à la draft de cartes.'],
        ['Splendor', 'Stratégie', 2, 4, 30, 10, 'Devenez le marchand de pierres précieuses le plus prestigieux.'],
        ['Terraforming Mars', 'Stratégie', 1, 5, 120, 12, 'Rendez la planète Mars habitable à la tête d\'une corporation.'],
        ['Carcassonne', 'Famille', 2, 5, 45, 7, 'Construisez la campagne médiévale tuile après tuile.'],
        ['Les Aventuriers du Rail', 'Famille', 2, 5, 60, 8, 'Reliez les villes d\'Amérique du Nord par le rail.'],
        ['Azul', 'Famille', 2, 4, 45, 8, 'Décorez les murs du palais royal avec des azulejos.'],
        ['Dixit', 'Ambiance', 3, 8, 30, 8, 'Faites deviner votre carte grâce à un indice ni trop simple ni trop obscur.'],
        ['Codenames', 'Ambiance', 2, 8, 15, 10, 'Retrouvez vos agents secrets à partir d\'un seul mot.'],
        ['Time\'s Up', 'Ambiance', 4, 12, 45, 12, 'Faites deviner des célébrités en trois manches de plus en plus difficiles.'],
    ];

    // Nom du jeu, note, commentaire
    private const REVIEWS = [
        ['Catan', 4, 'Un classique, idéal pour découvrir les jeux modernes.'],
        ['Catan', 5, 'Les échanges donnent lieu à des négociations mémorables.'],
        ['Catan', 4, 'Le hasard des dés peut frustrer, mais on y revient toujours.'],
        ['Azul', 5, 'Magnifique et très facile à expliquer.'],
        ['Azul', 4, 'Plus méchant qu\'il n\'y paraît !'],
        ['Dixit', 5, 'Parfait pour les soirées en famille.'],
    ];

    public function load(ObjectManager $manager): void
    {
        $categories = [];
        foreach (self::CATEGORIES as $name) {
            $categories[$name] = (new Category())->setName($name);
            $manager->persist($categories[$name]);
        }

        $games = [];
        foreach (self::GAMES as [$name, $category, $minPlayers, $maxPlayers, $duration, $minAge, $description]) {
            $games[$name] = (new Game())
                ->setName($name)
                ->setCategory($categories[$category])
                ->setMinPlayers($minPlayers)
                ->setMaxPlayers($maxPlayers)
                ->setDurationMinutes($duration)
                ->setMinAge($minAge)
                ->setDescription($description);
            $manager->persist($games[$name]);
        }

        foreach (self::REVIEWS as [$gameName, $rating, $comment]) {
            $review = (new Review())->setRating($rating)->setComment($comment);
            $games[$gameName]->addReview($review);
            $manager->persist($review);
        }

        $manager->flush();
    }
}
