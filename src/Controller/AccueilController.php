<?php

namespace App\Controller;

use App\Repository\MondeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Point d'entrée commun : on choisit une intention, jamais un âge. */
class AccueilController extends AbstractController
{
    #[Route('/', name: 'accueil')]
    public function index(MondeRepository $mondes): Response
    {
        return $this->render('accueil/index.html.twig', [
            'mondes' => $mondes->findBy([], ['ordre' => 'ASC']),
        ]);
    }
}
