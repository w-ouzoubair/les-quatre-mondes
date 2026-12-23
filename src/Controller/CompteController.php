<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Espace utilisateur adulte : commandes, billets, annulation. */
class CompteController extends AbstractController
{
    #[Route('/compte', name: 'compte')]
    public function index(): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        // Prochaine visite : le premier créneau à venir d'une commande payée (billets ou séjour).
        $prochaine = null;
        $maintenant = new \DateTimeImmutable();
        foreach ($user->getCommandes() as $c) {
            if ($c->getStatut() !== 'payee') {
                continue;
            }
            foreach ($c->getLignes() as $l) {
                $cr = $l->getCreneau();
                if ($cr && $cr->getDebut() > $maintenant && (!$prochaine || $cr->getDebut() < $prochaine['creneau']->getDebut())) {
                    $prochaine = ['commande' => $c, 'creneau' => $cr];
                }
            }
        }
        $commandes = $user->getCommandes()->toArray();
        usort($commandes, fn ($a, $b) => $b->getCreeLe() <=> $a->getCreeLe());
        return $this->render('compte/index.html.twig', ['user' => $user, 'prochaine' => $prochaine, 'commandes' => $commandes]);
    }
}
