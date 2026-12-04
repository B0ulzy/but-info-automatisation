<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Review;
use App\Form\GameType;
use App\Form\ReviewType;
use App\Repository\GameRepository;
use App\Service\RatingCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

class GameController extends AbstractController
{
    #[Route('/', name: 'game_index', methods: ['GET'])]
    public function index(GameRepository $gameRepository, #[MapQueryParameter] ?int $players = null): Response
    {
        $games = $gameRepository->findAllOrderedByName();

        // Le catalogue est petit : on filtre en PHP pour réutiliser la règle métier de Game.
        if (null !== $players) {
            $games = array_filter($games, fn (Game $game) => $game->isSuitableFor($players));
        }

        return $this->render('game/index.html.twig', [
            'games' => $games,
            'players' => $players,
        ]);
    }

    #[Route('/games/new', name: 'game_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $game = new Game();
        $form = $this->createForm(GameType::class, $game);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($game);
            $entityManager->flush();
            $this->addFlash('success', 'Le jeu a été ajouté.');

            return $this->redirectToRoute('game_show', ['id' => $game->getId()]);
        }

        return $this->render('game/form.html.twig', [
            'title' => 'Ajouter un jeu',
            'form' => $form,
        ]);
    }

    #[Route('/games/{id}', name: 'game_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Game $game, Request $request, EntityManagerInterface $entityManager, RatingCalculator $ratingCalculator): Response
    {
        $review = new Review();
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $game->addReview($review);
            $entityManager->persist($review);
            $entityManager->flush();
            $this->addFlash('success', 'Merci pour votre avis !');

            return $this->redirectToRoute('game_show', ['id' => $game->getId()]);
        }

        return $this->render('game/show.html.twig', [
            'game' => $game,
            'averageRating' => $ratingCalculator->average($game->getReviews()),
            'reviewForm' => $form,
        ]);
    }

    #[Route('/games/{id}/edit', name: 'game_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Game $game, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(GameType::class, $game);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le jeu a été modifié.');

            return $this->redirectToRoute('game_show', ['id' => $game->getId()]);
        }

        return $this->render('game/form.html.twig', [
            'title' => 'Modifier « '.$game->getName().' »',
            'form' => $form,
        ]);
    }
}
