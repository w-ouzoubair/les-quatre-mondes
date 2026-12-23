<?php

namespace App\Service;

use App\Entity\Creneau;
use App\Entity\Produit;
use App\Exception\ReservationRefuseeException;
use App\Repository\CreneauRepository;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Panier unique, gardé en session : billets, nuits, activités et boutique ensemble.
 * Rien n'est réservé tant que la commande n'est pas validée (voir ReservationService).
 */
class Panier
{
    private const CLE = 'q4m_panier';

    public function __construct(
        private RequestStack $requestStack,
        private ProduitRepository $produits,
        private CreneauRepository $creneaux,
        private ReglesReservation $regles,
    ) {}

    public function ajouter(Produit $produit, ?Creneau $creneau, int $quantite, ?string $choix = null): void
    {
        $this->ajouterGroupe($creneau, [[$produit, $quantite]], $choix);
    }

    /** Change la quantité d'une ligne (boutons − et + du panier). 0 = retirer. */
    public function changerQuantite(string $cle, int $quantite): void
    {
        $items = $this->brut();
        if (!isset($items[$cle])) {
            return;
        }
        if ($quantite < 1) {
            unset($items[$cle]);
            $this->enregistrer($items);
            return;
        }
        $avant = $items[$cle]['q'];
        $items[$cle]['q'] = min(30, $quantite);
        if ($items[$cle]['c'] && $quantite > $avant && ($creneau = $this->creneaux->find($items[$cle]['c']))) {
            [$places, $adultes, $enfants] = $this->totauxCreneau($items, $creneau);
            try {
                $this->regles->verifier($creneau, $places, $adultes, $enfants);
            } catch (ReservationRefuseeException $e) {
                throw new \InvalidArgumentException($e->getMessage(), 0, $e);
            }
        }
        $this->enregistrer($items);
    }

    /**
     * Ajoute d'un coup plusieurs tarifs sur le même créneau (ex. 2 adultes + 3 enfants),
     * puis vérifie les règles sur TOUT ce que le panier contient pour ce créneau.
     * Rien n'est ajouté si une règle n'est pas respectée.
     *
     * @param list<array{0: Produit, 1: int}> $tarifs
     * @throws \InvalidArgumentException message à afficher au visiteur
     */
    public function ajouterGroupe(?Creneau $creneau, array $tarifs, ?string $choix = null): void
    {
        $items = $this->brut();
        $ajout = false;
        foreach ($tarifs as [$produit, $quantite]) {
            if ($quantite < 1) {
                continue;
            }
            if ($produit->necessiteCreneau() && ($creneau === null || $creneau->getActivite() !== $produit->getActivite())) {
                throw new \InvalidArgumentException('Choisissez un créneau pour « '.$produit->getNom().' ».');
            }
            $cle = $produit->getId().'-'.($produit->necessiteCreneau() ? $creneau->getId() : 0).($choix ? '-'.substr(md5($choix), 0, 6) : '');
            $items[$cle] = [
                'p' => $produit->getId(),
                'c' => $produit->necessiteCreneau() ? $creneau->getId() : null,
                'q' => ($items[$cle]['q'] ?? 0) + $quantite,
                'o' => $choix,
            ];
            $ajout = true;
        }
        if (!$ajout) {
            throw new \InvalidArgumentException('Indiquez au moins une personne.');
        }

        if ($creneau !== null) {
            [$places, $adultes, $enfants] = $this->totauxCreneau($items, $creneau);
            try {
                $this->regles->verifier($creneau, $places, $adultes, $enfants);
            } catch (ReservationRefuseeException $e) {
                throw new \InvalidArgumentException($e->getMessage(), 0, $e);
            }
        }
        $this->enregistrer($items);
    }

    /** @return array{0: int, 1: int, 2: int} places, adultes, enfants du panier sur ce créneau */
    private function totauxCreneau(array $items, Creneau $creneau): array
    {
        $places = $adultes = $enfants = 0;
        foreach ($items as $item) {
            if ($item['c'] !== $creneau->getId() || !($p = $this->produits->find($item['p']))) {
                continue;
            }
            $places += $item['q'] * $p->getPlacesParUnite();
            $adultes += $item['q'] * $p->getAdultesParUnite();
            $enfants += $item['q'] * $p->getEnfantsParUnite();
        }
        return [$places, $adultes, $enfants];
    }

    public function retirer(string $cle): void
    {
        $items = $this->brut();
        unset($items[$cle]);
        $this->enregistrer($items);
    }

    public function vider(): void
    {
        $this->enregistrer([]);
    }

    /**
     * Lignes lisibles pour les templates et la commande.
     * @return list<array{cle: string, produit: Produit, creneau: ?Creneau, quantite: int, sousTotal: int}>
     */
    public function lignes(): array
    {
        $lignes = [];
        foreach ($this->brut() as $cle => $item) {
            $produit = $this->produits->find($item['p']);
            if (!$produit || !$produit->isActif()) {
                continue;
            }
            $creneau = $item['c'] ? $this->creneaux->find($item['c']) : null;
            $lignes[] = [
                'cle' => (string) $cle,
                'produit' => $produit,
                'creneau' => $creneau,
                'quantite' => (int) $item['q'],
                'choix' => $item['o'] ?? null,
                'sousTotal' => $produit->getPrix() * (int) $item['q'],
            ];
        }
        return $lignes;
    }

    /** Total en centimes. */
    public function total(): int
    {
        return array_sum(array_column($this->lignes(), 'sousTotal'));
    }

    public function nombre(): int
    {
        return array_sum(array_map(fn ($i) => (int) $i['q'], $this->brut()));
    }

    public function estVide(): bool
    {
        return $this->brut() === [];
    }

    /** @return array<string, array{p: int, c: ?int, q: int}> */
    private function brut(): array
    {
        return $this->requestStack->getSession()->get(self::CLE, []);
    }

    private function enregistrer(array $items): void
    {
        $this->requestStack->getSession()->set(self::CLE, $items);
    }
}
