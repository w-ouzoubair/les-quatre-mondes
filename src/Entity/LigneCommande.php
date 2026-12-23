<?php

namespace App\Entity;

use App\Repository\LigneCommandeRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une ligne de commande. Si elle a un créneau, c'est une RÉSERVATION :
 * elle consomme (quantité × places par unité) places sur ce créneau.
 */
#[ORM\Entity(repositoryClass: LigneCommandeRepository::class)]
class LigneCommande
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Commande $commande = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Produit $produit = null;

    #[ORM\ManyToOne]
    private ?Creneau $creneau = null;

    #[ORM\Column]
    private int $quantite = 1;

    /** Prix copié au moment de l'achat : un changement de tarif ne modifie pas les anciennes commandes. */
    #[ORM\Column]
    private int $prixUnitaire = 0;

    /** Option choisie (coloris d'un produit de la boutique). */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $choix = null;

    public function getChoix(): ?string { return $this->choix; }
    public function setChoix(?string $v): static { $this->choix = $v; return $this; }

    public function getId(): ?int { return $this->id; }
    public function getCommande(): ?Commande { return $this->commande; }
    public function setCommande(?Commande $c): static { $this->commande = $c; return $this; }
    public function getProduit(): ?Produit { return $this->produit; }
    public function setProduit(Produit $p): static { $this->produit = $p; $this->prixUnitaire = $p->getPrix(); return $this; }
    public function getCreneau(): ?Creneau { return $this->creneau; }
    public function setCreneau(?Creneau $c): static { $this->creneau = $c; return $this; }
    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $q): static { $this->quantite = max(1, $q); return $this; }
    public function getPrixUnitaire(): int { return $this->prixUnitaire; }

    public function getSousTotal(): int { return $this->prixUnitaire * $this->quantite; }

    public function getPlacesConsommees(): int
    {
        return $this->quantite * ($this->produit?->getPlacesParUnite() ?? 1);
    }

    public function getAdultes(): int { return $this->quantite * ($this->produit?->getAdultesParUnite() ?? 0); }
    public function getEnfants(): int { return $this->quantite * ($this->produit?->getEnfantsParUnite() ?? 0); }
}
