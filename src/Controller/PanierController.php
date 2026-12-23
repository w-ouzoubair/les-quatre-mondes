<?php

namespace App\Controller;

use App\Repository\CreneauRepository;
use App\Repository\ProduitRepository;
use App\Service\Panier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/panier')]
class PanierController extends AbstractController
{
    #[Route('', name: 'panier')]
    public function index(Panier $panier, ProduitRepository $produits): Response
    {
        $lignes = $panier->lignes();
        // « Complétez votre visite » : 3 suggestions qui ne sont pas déjà dans le panier.
        $dejaLa = array_map(fn ($l) => $l['produit']->getId(), $lignes);
        $suggestions = array_values(array_filter(
            array_merge($produits->findBy(['type' => 'activite', 'actif' => true], ['ordre' => 'ASC']), $produits->findBy(['type' => 'boutique', 'actif' => true], ['ordre' => 'ASC'])),
            fn ($p) => !in_array($p->getId(), $dejaLa, true) && ($p->getType() !== 'activite' || str_starts_with($p->getNom(), 'Adulte'))
        ));
        return $this->render('panier/index.html.twig', [
            'lignes' => $lignes,
            'articles' => $this->articles($lignes),
            'total' => $panier->total(),
            'suggestions' => array_slice($suggestions, 0, 3),
        ]);
    }

    #[Route('/quantite/{cle}', name: 'panier_quantite', methods: ['POST'])]
    public function quantite(string $cle, Request $request, Panier $panier): Response
    {
        if ($this->isCsrfTokenValid('panier', (string) $request->request->get('_token'))) {
            try {
                $panier->changerQuantite($cle, $request->request->getInt('quantite'));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('erreur', $e->getMessage());
            }
        }
        return $this->redirectToRoute('panier');
    }

    #[Route('/ajouter', name: 'panier_ajouter', methods: ['POST'])]
    public function ajouter(Request $request, Panier $panier, ProduitRepository $produits, CreneauRepository $creneaux): Response
    {
        if (!$this->isCsrfTokenValid('panier', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $produit = $produits->find($request->request->getInt('produit'));
        if (!$produit) {
            throw $this->createNotFoundException();
        }
        $creneauId = $request->request->getInt('creneau');
        $creneau = $creneauId ? $creneaux->find($creneauId) : null;

        try {
            // Coloris et taille : on n'accepte que ceux du produit (sinon le premier proposé).
            $coloris = array_column($produit->getListeCouleurs(), 'nom');
            $tailles = $produit->getListeTailles();
            $c = (string) $request->request->get('couleur');
            $t = (string) $request->request->get('taille');
            $c = $coloris ? (in_array($c, $coloris, true) ? $c : $coloris[0]) : null;
            $t = $tailles ? (in_array($t, $tailles, true) ? $t : $tailles[0]) : null;
            $choix = implode(' · ', array_filter([$c, $t ? 'Taille '.$t : null])) ?: null;
            $panier->ajouter($produit, $creneau, max(1, min(30, $request->request->getInt('quantite', 1))), $choix);
            $this->addFlash('succes', '« '.$produit->getNom().' » ajouté au panier.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }
        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('panier'));
    }

    /** Retire une ou plusieurs lignes (un article « billets » regroupe plusieurs lignes : cle=a,b,c). */
    #[Route('/retirer/{cle}', name: 'panier_retirer', methods: ['POST'])]
    public function retirer(string $cle, Request $request, Panier $panier): Response
    {
        if ($this->isCsrfTokenValid('panier', (string) $request->request->get('_token'))) {
            foreach (explode(',', $cle) as $c) {
                $panier->retirer($c);
            }
        }
        return $this->redirectToRoute('panier');
    }

    /**
     * Regroupe les lignes du panier comme sur la maquette : les billets d'un même créneau forment UN article
     * (« Samedi 19 décembre · Matin · 1 adulte, 2 enfants »), les nuits d'un même lodge aussi.
     */
    private function articles(array $lignes): array
    {
        $articles = [];
        foreach ($lignes as $l) {
            $p = $l['produit'];
            $type = $p->getType();
            $cle = match ($type) {
                'billet' => 'billet-'.($l['creneau']?->getId() ?? 0),
                'sejour' => 'sejour-'.$p->getId(),
                default => $l['cle'],
            };
            $a = &$articles[$cle];
            $a ??= ['type' => $type, 'produit' => $p, 'creneau' => $l['creneau'], 'lignes' => [], 'total' => 0, 'cles' => []];
            $a['lignes'][] = $l;
            $a['total'] += $l['sousTotal'];
            $a['cles'][] = $l['cle'];
            unset($a);
        }
        return array_values($articles);
    }
}
