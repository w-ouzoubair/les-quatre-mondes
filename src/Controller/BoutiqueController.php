<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Boutique de souvenirs (maquettes Figma page « merch ») + pass annuels. */
#[Route('/boutique')]
class BoutiqueController extends AbstractController
{
    #[Route('', name: 'boutique')]
    public function index(Request $request, ProduitRepository $produits): Response
    {
        $articles = $produits->findBy(['type' => 'boutique', 'actif' => true], ['ordre' => 'ASC']);
        // Rayons = premier mot de la catégorie (« Éco-responsable / Gourdes » → « Éco-responsable »).
        $rayons = [];
        foreach ($articles as $p) {
            $rayons[$this->rayon($p)] = true;
        }
        $filtre = (string) $request->query->get('rayon');
        if ($filtre !== '') {
            $articles = array_values(array_filter($articles, fn (Produit $p) => $this->rayon($p) === $filtre));
        }
        return $this->render('boutique/index.html.twig', [
            'articles' => $articles,
            'rayons' => array_keys($rayons),
            'filtre' => $filtre,
            'pass' => $produits->findBy(['type' => 'pass', 'actif' => true], ['ordre' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'boutique_produit', requirements: ['id' => '\d+'])]
    public function produit(Produit $produit, ProduitRepository $produits): Response
    {
        if (!in_array($produit->getType(), ['boutique', 'pass'], true) || !$produit->isActif()) {
            throw $this->createNotFoundException();
        }
        $autres = array_values(array_filter($produits->findBy(['type' => 'boutique', 'actif' => true], ['ordre' => 'ASC']), fn ($p) => $p !== $produit));
        return $this->render('boutique/produit.html.twig', ['produit' => $produit, 'autres' => array_slice($autres, 0, 4)]);
    }

    private function rayon(Produit $p): string
    {
        return trim(explode('/', (string) ($p->getCategorie() ?: 'Souvenirs'))[0]);
    }
}
