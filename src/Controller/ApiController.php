<?php

namespace App\Controller;

use App\Repository\MondeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** Les mêmes données, en JSON, pour le carnet vivant ou une future application mobile. */
class ApiController extends AbstractController
{
    #[Route('/api/mondes', name: 'api_mondes', methods: ['GET'])]
    public function mondes(MondeRepository $mondes): JsonResponse
    {
        $out = [];
        foreach ($mondes->findBy([], ['ordre' => 'ASC']) as $m) {
            $out[] = [
                'slug' => $m->getSlug(),
                'nom' => $m->getNom(),
                'couleur' => $m->getCouleur(),
                'verbe' => $m->getVerbe(),
                'explorateur' => ['geste' => $m->getGeste(), 'consigne' => $m->getConsigne(), 'lecon' => $m->getLecon()],
                'visite' => $m->getTexteVisite(),
                'animaux' => array_map(fn ($a) => [
                    'id' => $a->getId(),
                    'nom' => $a->getNom(),
                    'visite' => $a->getTexteVisite(),
                    'explorateur' => $a->getTexteExplorateur(),
                    'visibleEnInterieur' => $a->isVisibleEnInterieur(),
                ], $m->getAnimaux()->toArray()),
            ];
        }
        return $this->json($out);
    }
}
