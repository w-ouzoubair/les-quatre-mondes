<?php

namespace App\Controller;

use App\Entity\Animal;
use App\Repository\AnimalRepository;
use App\Repository\MondeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * « Nos animaux » côté adultes uniquement (?monde=abysses filtre).
 * Les enfants découvrent les animaux par les jeux de l'espace Explorateur (/aventure).
 */
#[Route('/animaux')]
class AnimauxController extends AbstractController
{
    #[Route('', name: 'animaux')]
    public function index(Request $request, MondeRepository $mondes, AnimalRepository $animaux): Response
    {
        if ($request->query->get('vue') === 'enfant') {
            return $this->redirectToRoute('aventure');
        }
        $liste = $mondes->findBy([], ['ordre' => 'ASC']);
        $filtre = $request->query->get('monde');
        $groupes = [];
        foreach ($liste as $m) {
            if ($filtre && $m->getSlug() !== $filtre) {
                continue;
            }
            $a = $m->getAnimaux()->toArray();
            usort($a, fn (Animal $x, Animal $y) => strcmp($x->getNom(), $y->getNom()));
            $groupes[] = ['monde' => $m, 'animaux' => $a];
        }
        return $this->render('animaux/index.html.twig', [
            'mondes' => $liste,
            'groupes' => $groupes,
            'filtre' => $filtre,
            'total' => count($animaux->findAll()),
        ]);
    }

    #[Route('/{id}', name: 'animaux_fiche', requirements: ['id' => '\d+'])]
    public function fiche(Animal $animal, Request $request): Response
    {
        if ($request->query->get('vue') === 'enfant') {
            return $this->redirectToRoute('aventure_monde', ['slug' => $animal->getMonde()?->getSlug()]);
        }
        $voisins = array_values(array_filter($animal->getMonde()->getAnimaux()->toArray(), fn ($a) => $a !== $animal));
        return $this->render('animaux/fiche.html.twig', [
            'animal' => $animal,
            'voisins' => array_slice($voisins, 0, 4),
        ]);
    }
}
