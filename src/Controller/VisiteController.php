<?php

namespace App\Controller;

use App\Entity\Activite;
use App\Entity\Monde;
use App\Repository\ActiviteRepository;
use App\Repository\CreneauRepository;
use App\Repository\MondeRepository;
use App\Repository\ProduitRepository;
use App\Service\Panier;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Parcours B « Je prépare ma visite » : vouvoiement, prix d'abord, achat rapide. */
#[Route('/visite')]
class VisiteController extends AbstractController
{
    /** « Les 4 mondes · Préparer votre visite » (maquette 317:4275). */
    #[Route('', name: 'visite')]
    public function index(MondeRepository $mondes, ProduitRepository $produits): Response
    {
        $billets = $this->billetsParOrdre($produits);
        return $this->render('visite/index.html.twig', [
            'mondes' => $mondes->findBy([], ['ordre' => 'ASC']),
            'prixAdulte' => isset($billets[1]) ? $billets[1]->getPrix() : null,
            'lodge' => $produits->findOneBy(['type' => 'sejour', 'actif' => true], ['ordre' => 'ASC']),
        ]);
    }

    /** Page d'un monde pour les adultes (maquette « Aquarium ») : photos, animaux à découvrir, infos pratiques. */
    #[Route('/monde/{slug}', name: 'visite_monde')]
    public function monde(#[MapEntity(mapping: ['slug' => 'slug'])] Monde $monde, MondeRepository $mondes, ActiviteRepository $activites): Response
    {
        $tous = $mondes->findBy([], ['ordre' => 'ASC']);
        return $this->render('visite/monde.html.twig', [
            'monde' => $monde,
            'numero' => array_search($monde, $tous, true) + 1,
            'total' => count($tous),
            'autres' => array_values(array_filter($tous, fn ($m) => $m !== $monde)),
            'activites' => $activites->findBy(['monde' => $monde, 'type' => Activite::TYPE_ANIMATION]),
        ]);
    }

    /**
     * Simulateur de prix (persona Karim) puis choix du créneau.
     * ?a=1&e=2&b=0&date=2026-12-19
     */
    #[Route('/billets', name: 'visite_billets')]
    public function billets(Request $request, ProduitRepository $produits, ActiviteRepository $activites, CreneauRepository $creneaux): Response
    {
        $a = max(0, min(10, $request->query->getInt('a', 2)));
        $e = max(0, min(10, $request->query->getInt('e', 2)));
        $b = max(0, min(10, $request->query->getInt('b', 0)));

        $billets = $this->billetsParOrdre($produits);
        $passFamille = $produits->findOneBy(['type' => 'pass', 'ordre' => 12]);

        // Formule « au détail »
        $detail = $a * $billets[1]->getPrix() + $e * $billets[2]->getPrix();
        // Formule « famille » : un billet 2 + 2, le reste au détail
        $famille = null;
        if ($a >= 2 && $e >= 2) {
            $famille = $billets[4]->getPrix() + ($a - 2) * $billets[1]->getPrix() + ($e - 2) * $billets[2]->getPrix();
        }
        $meilleur = $famille !== null && $famille < $detail ? 'famille' : 'detail';
        $prixVisite = $meilleur === 'famille' ? $famille : $detail;
        $visitesPourAmortirPass = ($passFamille && $prixVisite > 0) ? (int) ceil($passFamille->getPrix() / $prixVisite) : null;

        // Créneaux de la date choisie
        $entree = $activites->findOneBy(['type' => Activite::TYPE_ENTREE]);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->query->get('date')) ?: new \DateTimeImmutable('today');
        if ($date < new \DateTimeImmutable('today')) {
            $date = new \DateTimeImmutable('today');
        }
        $liste = $entree ? $creneaux->aVenir($entree, $date, $date->modify('+1 day')) : [];

        // Calendrier du mois (maquette « 3. Date et créneau ») : un jour est choisissable s'il reste assez de places.
        $mois = \DateTimeImmutable::createFromFormat('!Y-m', (string) $request->query->get('mois')) ?: $date->modify('first day of this month');
        $mois = $mois->modify('first day of this month');
        $groupe = $a + $e + $b;
        $libres = [];
        if ($entree) {
            foreach ($creneaux->entre($mois, $mois->modify('+1 month'), $entree) as $c) {
                if ($c->isReservable() && $c->getPlacesRestantes() >= max(1, $groupe)) {
                    $libres[$c->getDebut()->format('Y-m-d')] = true;
                }
            }
        }
        $jours = [];
        $debutGrille = $mois->modify('-'.((int) $mois->format('N') - 1).' days');
        for ($j = $debutGrille; $j < $mois->modify('+1 month') || (int) $j->format('N') !== 1; $j = $j->modify('+1 day')) {
            $jours[] = ['date' => $j, 'dansLeMois' => $j->format('m') === $mois->format('m'), 'libre' => isset($libres[$j->format('Y-m-d')])];
        }

        return $this->render('visite/billets.html.twig', [
            'a' => $a, 'e' => $e, 'b' => $b,
            'detail' => $detail, 'famille' => $famille, 'meilleur' => $meilleur,
            'pass' => $passFamille, 'visitesPass' => $visitesPourAmortirPass,
            'date' => $date, 'creneaux' => $liste, 'billets' => $billets, 'entree' => $entree,
            'mois' => $mois, 'jours' => $jours,
            'moisPrecedent' => $mois > new \DateTimeImmutable('first day of this month midnight') ? $mois->modify('-1 month')->format('Y-m') : null,
            'moisSuivant' => $mois->modify('+1 month')->format('Y-m'),
        ]);
    }

    /** Ajoute au panier les billets correspondant à la composition de la famille. */
    #[Route('/billets/ajouter', name: 'visite_billets_ajouter', methods: ['POST'])]
    public function ajouterBillets(Request $request, ProduitRepository $produits, CreneauRepository $creneaux, Panier $panier): Response
    {
        if (!$this->isCsrfTokenValid('billets', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $creneau = $creneaux->find($request->request->getInt('creneau'));
        if (!$creneau) {
            $this->addFlash('erreur', 'Choisissez un créneau.');
            return $this->redirectToRoute('visite_billets', $request->request->all());
        }
        $a = $request->request->getInt('a');
        $e = $request->request->getInt('e');
        $b = $request->request->getInt('b');
        $billets = $this->billetsParOrdre($produits);

        $tarifs = [];
        if ($request->request->get('formule') === 'famille' && $a >= 2 && $e >= 2) {
            $tarifs[] = [$billets[4], 1];
            $a -= 2;
            $e -= 2;
        }
        $tarifs[] = [$billets[1], $a];
        $tarifs[] = [$billets[2], $e];
        $tarifs[] = [$billets[3], $b];

        try {
            // Tout le groupe d'un coup : les règles du créneau sont vérifiées sur la famille entière.
            $panier->ajouterGroupe($creneau, $tarifs);
        } catch (\InvalidArgumentException $ex) {
            $this->addFlash('erreur', $ex->getMessage());
            return $this->redirectToRoute('visite_billets', ['a' => $request->request->getInt('a'), 'e' => $request->request->getInt('e'), 'b' => $b, 'date' => $creneau->getDebut()->format('Y-m-d')]);
        }

        $this->addFlash('succes', 'Billets ajoutés au panier.');
        return $this->redirectToRoute('panier');
    }

    #[Route('/sejours', name: 'visite_sejours')]
    public function sejours(Request $request, ProduitRepository $produits, CreneauRepository $creneaux): Response
    {
        // Barre de recherche de la maquette « Hôtels » : arrivée, nombre de nuits, voyageurs.
        $arrivee = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->query->get('arrivee')) ?: new \DateTimeImmutable('tomorrow');
        if ($arrivee < new \DateTimeImmutable('today')) {
            $arrivee = new \DateTimeImmutable('today');
        }
        $nuits = max(1, min(7, $request->query->getInt('nuits', 1)));
        $offres = [];
        foreach ($produits->findBy(['type' => 'sejour', 'actif' => true], ['ordre' => 'ASC']) as $p) {
            $liste = $p->getActivite() ? $creneaux->entre($arrivee, $arrivee->modify('+'.$nuits.' days'), $p->getActivite()) : [];
            $libres = array_filter($liste, fn ($c) => $c->isReservable());
            $restant = $libres ? min(array_map(fn ($c) => $c->getPlacesRestantes(), $libres)) : 0;
            $offres[] = ['produit' => $p, 'disponible' => count($libres) === $nuits, 'restant' => $restant];
        }
        $choisi = null;
        foreach ($offres as $o) {
            if ($o['produit']->getId() === $request->query->getInt('lodge') && $o['disponible']) {
                $choisi = $o;
            }
        }
        return $this->render('visite/sejours.html.twig', [
            'offres' => $offres, 'arrivee' => $arrivee, 'nuits' => $nuits, 'choisi' => $choisi,
            'adultes' => max(1, min(4, $request->query->getInt('adultes', 2))), 'enfants' => max(0, min(3, $request->query->getInt('enfants', 2))),
        ]);
    }

    /** Ajoute au panier toutes les nuits du séjour (une nuit = un créneau de l'activité « Nuit au lodge »). */
    #[Route('/sejours/reserver', name: 'visite_sejours_reserver', methods: ['POST'])]
    public function reserverSejour(Request $request, ProduitRepository $produits, CreneauRepository $creneaux, Panier $panier): Response
    {
        if (!$this->isCsrfTokenValid('sejour', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $p = $produits->find($request->request->getInt('lodge'));
        $arrivee = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->request->get('arrivee'));
        $nuits = max(1, min(7, $request->request->getInt('nuits', 1)));
        if (!$p || $p->getType() !== 'sejour' || !$arrivee || !$p->getActivite()) {
            throw $this->createNotFoundException();
        }
        $liste = $creneaux->entre($arrivee, $arrivee->modify('+'.$nuits.' days'), $p->getActivite());
        try {
            // On vérifie toutes les nuits AVANT d'en ajouter une : pas de séjour à moitié dans le panier.
            if (count($liste) !== $nuits || array_filter($liste, fn ($c) => !$c->isReservable()) !== []) {
                throw new \InvalidArgumentException('Ce lodge n\'est pas disponible toutes les nuits demandées.');
            }
            foreach ($liste as $c) {
                $panier->ajouter($p, $c, 1);
            }
            $this->addFlash('succes', $p->getNomComplet().' · '.$nuits.' nuit'.($nuits > 1 ? 's' : '').' ajouté au panier.');
            return $this->redirectToRoute('panier');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('erreur', $e->getMessage());
            return $this->redirectToRoute('visite_sejours', ['arrivee' => $arrivee->format('Y-m-d'), 'nuits' => $nuits]);
        }
    }

    /** Une carte par activité : ses règles, ses tarifs (adulte, enfant...) et ses créneaux. */
    #[Route('/activites', name: 'visite_activites')]
    public function activites(ActiviteRepository $activites, ProduitRepository $produits, CreneauRepository $creneaux): Response
    {
        $offres = [];
        $du = new \DateTimeImmutable('today');
        foreach ($activites->findBy(['type' => Activite::TYPE_ANIMATION], ['nom' => 'ASC']) as $act) {
            $tarifs = $produits->findBy(['activite' => $act, 'type' => 'activite', 'actif' => true], ['ordre' => 'ASC']);
            if ($tarifs === []) {
                continue;
            }
            $offres[] = ['activite' => $act, 'tarifs' => $tarifs, 'creneaux' => $creneaux->aVenir($act, $du, $du->modify('+14 days'))];
        }
        return $this->render('visite/activites.html.twig', ['offres' => $offres]);
    }

    /** Réserve un groupe (plusieurs tarifs) sur un créneau d'activité. */
    #[Route('/activites/reserver', name: 'visite_activite_reserver', methods: ['POST'])]
    public function reserverActivite(Request $request, ProduitRepository $produits, CreneauRepository $creneaux, Panier $panier): Response
    {
        if (!$this->isCsrfTokenValid('activite', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $creneau = $creneaux->find($request->request->getInt('creneau'));
        if (!$creneau) {
            $this->addFlash('erreur', 'Choisissez un créneau.');
            return $this->redirectToRoute('visite_activites');
        }
        $tarifs = [];
        foreach ((array) $request->request->all('quantites') as $id => $q) {
            $p = $produits->find((int) $id);
            if ($p && $p->isActif() && $p->getActivite() === $creneau->getActivite()) {
                $tarifs[] = [$p, max(0, min(30, (int) $q))];
            }
        }
        try {
            $panier->ajouterGroupe($creneau, $tarifs);
            $this->addFlash('succes', '« '.$creneau->getActivite()->getNom().' » ajouté au panier.');
            return $this->redirectToRoute('panier');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('erreur', $e->getMessage());
            return $this->redirect($this->generateUrl('visite_activites').'#activite-'.$creneau->getActivite()->getId());
        }
    }

    /** Ancienne adresse « Pass et boutique » : la boutique a maintenant sa propre page. */
    #[Route('/boutique', name: 'visite_boutique')]
    public function boutique(): Response
    {
        return $this->redirectToRoute('boutique', [], Response::HTTP_MOVED_PERMANENTLY);
    }

    /** Les 4 billets, rangés par leur champ « ordre » (1 adulte, 2 enfant, 3 moins de 3 ans, 4 famille). */
    private function billetsParOrdre(ProduitRepository $produits): array
    {
        $out = [];
        foreach ($produits->findBy(['type' => 'billet']) as $p) {
            $out[$p->getOrdre()] = $p;
        }
        foreach ([1, 2, 3, 4] as $o) {
            if (!isset($out[$o])) {
                throw $this->createNotFoundException('Billet manquant (ordre '.$o.') : rechargez les fixtures.');
            }
        }
        return $out;
    }
}
