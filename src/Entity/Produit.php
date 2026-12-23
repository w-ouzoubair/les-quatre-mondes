<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Tout ce qui s'achète : billet, pass annuel, nuit d'hôtel, activité, article de boutique.
 * Si le produit est lié à une activité, il faut choisir un créneau de cette activité.
 * Les prix sont en centimes (2400 = 24,00 €) pour éviter les erreurs d'arrondi.
 */
#[ORM\Entity(repositoryClass: ProduitRepository::class)]
class Produit
{
    public const TYPES = ['billet' => 'Billet', 'pass' => 'Pass annuel', 'sejour' => 'Nuit au parc', 'activite' => 'Activité', 'boutique' => 'Boutique'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $nom = '';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['billet', 'pass', 'sejour', 'activite', 'boutique'])]
    private string $type = 'billet';

    /** Prix TTC en centimes. */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $prix = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** Activité à réserver avec ce produit (entrée du parc, nourrissage, nuit au lodge...). */
    #[ORM\ManyToOne]
    private ?Activite $activite = null;

    /** Places consommées par unité (une chambre = 1 place, un billet = 1 place). */
    #[ORM\Column]
    private int $placesParUnite = 1;

    /** Pour les règles d'encadrement : combien d'adultes et d'enfants compte une unité (famille 2 + 2). */
    #[ORM\Column]
    private int $adultesParUnite = 0;

    #[ORM\Column]
    private int $enfantsParUnite = 0;

    /** Critère tarifaire affiché : tranche d'âge (vide = sans condition d'âge). */
    #[ORM\Column(nullable: true)]
    private ?int $ageMin = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMax = null;

    // ---------- Boutique et lodges ----------

    /** Photo du produit (public/uploads/produits). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    /** Fil d'Ariane de la boutique : « Éco-responsable / Gourdes ». */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $categorie = null;

    /** Coloris proposés, un par ligne : « Noir #1E1E1E ». Vide = pas de choix. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $couleurs = null;

    /** Tailles proposées, séparées par des virgules : « S, M, L » ou « 4 ans, 6 ans ». Vide = taille unique. */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $tailles = null;

    /** Petites étiquettes (« Inox recyclé, Zéro plastique »), séparées par des virgules. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $badges = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $caracteristiques = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $entretien = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $engagement = null;

    /** Stock boutique (vide = pas suivi). */
    #[ORM\Column(nullable: true)]
    private ?int $stock = null;

    /** Galerie de la fiche produit, une image par ligne (dossier uploads/produits).
     *  « Noir = gourde-noir.jpg » relie la photo au coloris : cliquer sur la pastille change la grande photo. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $galerie = null;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column]
    private int $ordre = 0;

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $v): static { $this->nom = $v; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $v): static { $this->type = $v; return $this; }
    public function getTypeLibelle(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getPrix(): int { return $this->prix; }
    public function setPrix(int $v): static { $this->prix = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getActivite(): ?Activite { return $this->activite; }
    public function setActivite(?Activite $a): static { $this->activite = $a; return $this; }
    public function getPlacesParUnite(): int { return $this->placesParUnite; }
    public function setPlacesParUnite(int $v): static { $this->placesParUnite = $v; return $this; }
    public function getAdultesParUnite(): int { return $this->adultesParUnite; }
    public function setAdultesParUnite(int $v): static { $this->adultesParUnite = max(0, $v); return $this; }
    public function getEnfantsParUnite(): int { return $this->enfantsParUnite; }
    public function setEnfantsParUnite(int $v): static { $this->enfantsParUnite = max(0, $v); return $this; }
    public function getAgeMin(): ?int { return $this->ageMin; }
    public function setAgeMin(?int $v): static { $this->ageMin = $v; return $this; }
    public function getAgeMax(): ?int { return $this->ageMax; }
    public function setAgeMax(?int $v): static { $this->ageMax = $v; return $this; }

    /** Critère tarifaire en clair : « 3 à 12 ans », « 13 ans et plus », « moins de 3 ans ». */
    public function getCritereAge(): ?string
    {
        return match (true) {
            $this->ageMin !== null && $this->ageMax !== null => $this->ageMin === 0 ? 'moins de '.($this->ageMax + 1).' ans' : $this->ageMin.' à '.$this->ageMax.' ans',
            $this->ageMin !== null => $this->ageMin.' ans et plus',
            $this->ageMax !== null => 'jusqu\'à '.$this->ageMax.' ans',
            default => null,
        };
    }

    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $v): static { $this->image = $v; return $this; }
    public function getCategorie(): ?string { return $this->categorie; }
    public function setCategorie(?string $v): static { $this->categorie = $v; return $this; }
    public function getCouleurs(): ?string { return $this->couleurs; }
    public function setCouleurs(?string $v): static { $this->couleurs = $v; return $this; }
    /** @return list<array{nom: string, hex: string}> */
    public function getListeCouleurs(): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $this->couleurs) as $ligne) {
            if (preg_match('/^(.+?)\s*(#[0-9a-fA-F]{6})?\s*$/', trim($ligne), $m) && $m[1] !== '') {
                $out[] = ['nom' => trim($m[1]), 'hex' => $m[2] ?? '#cccccc'];
            }
        }
        return $out;
    }
    public function getTailles(): ?string { return $this->tailles; }
    public function setTailles(?string $v): static { $this->tailles = $v; return $this; }
    /** @return list<string> */
    public function getListeTailles(): array { return array_values(array_filter(array_map('trim', explode(',', (string) $this->tailles)))); }

    public function getBadges(): ?string { return $this->badges; }
    public function setBadges(?string $v): static { $this->badges = $v; return $this; }
    /** @return list<string> */
    public function getListeBadges(): array { return array_values(array_filter(array_map('trim', explode(',', (string) $this->badges)))); }
    public function getCaracteristiques(): ?string { return $this->caracteristiques; }
    public function setCaracteristiques(?string $v): static { $this->caracteristiques = $v; return $this; }
    public function getEntretien(): ?string { return $this->entretien; }
    public function setEntretien(?string $v): static { $this->entretien = $v; return $this; }
    public function getEngagement(): ?string { return $this->engagement; }
    public function setEngagement(?string $v): static { $this->engagement = $v; return $this; }
    public function getStock(): ?int { return $this->stock; }
    public function setStock(?int $v): static { $this->stock = $v; return $this; }
    public function isEnStock(): bool { return $this->stock === null || $this->stock > 0; }

    public function getGalerie(): ?string { return $this->galerie; }
    public function setGalerie(?string $v): static { $this->galerie = $v; return $this; }
    /** @return list<array{couleur: ?string, fichier: string}> */
    public function getListeGalerie(): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $this->galerie) as $ligne) {
            $ligne = trim($ligne);
            if ($ligne === '') {
                continue;
            }
            [$a, $b] = str_contains($ligne, '=') ? array_map('trim', explode('=', $ligne, 2)) : [null, $ligne];
            $out[] = ['couleur' => $a, 'fichier' => $b];
        }
        return $out;
    }
    /** Image d'un coloris (« Noir » → gourde-noir.jpg), sinon null. */
    public function getImageCouleur(string $couleur): ?string
    {
        foreach ($this->getListeGalerie() as $g) {
            if ($g['couleur'] !== null && mb_strtolower($g['couleur']) === mb_strtolower($couleur)) {
                return $g['fichier'];
            }
        }
        return null;
    }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $v): static { $this->actif = $v; return $this; }
    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $v): static { $this->ordre = $v; return $this; }

    /** « Nourrissage des éléphants · Enfant » : lisible seul dans le panier et sur la facture. */
    public function getNomComplet(): string
    {
        return $this->type === 'activite' && $this->activite ? $this->activite->getNom().' · '.$this->nom : $this->nom;
    }

    public function necessiteCreneau(): bool { return $this->activite !== null; }

    public function __toString(): string { return $this->getNomComplet(); }
}
