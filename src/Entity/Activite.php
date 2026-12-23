<?php

namespace App\Entity;

use App\Repository\ActiviteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Tout ce qui se réserve sur un créneau : l'entrée du parc, un nourrissage,
 * un atelier, ou une nuit dans un hôtel. Un seul modèle pour toutes les réservations.
 */
#[ORM\Entity(repositoryClass: ActiviteRepository::class)]
class Activite
{
    public const TYPE_ENTREE = 'entree';
    public const TYPE_ANIMATION = 'animation';
    public const TYPE_NUIT = 'nuit';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $nom = '';

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_ANIMATION;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    private ?Monde $monde = null;

    /** Capacité proposée par défaut quand on crée des créneaux récurrents. */
    #[ORM\Column]
    private int $capaciteParDefaut = 20;

    /** Nombre maximum d'enfants par créneau, proposé par défaut à la création des créneaux (vide = pas de limite). */
    #[ORM\Column(nullable: true)]
    private ?int $maxEnfantsParDefaut = null;

    /** Âge minimum pour participer (vide = tous âges). Affiché au visiteur. */
    #[ORM\Column(nullable: true)]
    private ?int $ageMinimum = null;

    /** Encadrement : 1 adulte obligatoire pour N enfants (vide = pas de règle). */
    #[ORM\Column(nullable: true)]
    private ?int $enfantsParAdulte = null;

    /** Taille maximum d'un groupe dans une même réservation (vide = pas de limite). */
    #[ORM\Column(nullable: true)]
    private ?int $maxPersonnesParReservation = null;

    /** Les réservations ferment N heures avant le début du créneau (0 = jusqu'au début). */
    #[ORM\Column]
    private int $fermetureHeuresAvant = 0;

    /** Conditions particulières affichées telles quelles au visiteur (tenue, santé, annulation...). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $conditions = null;

    /** @var Collection<int, Creneau> */
    #[ORM\OneToMany(targetEntity: Creneau::class, mappedBy: 'activite', orphanRemoval: true)]
    #[ORM\OrderBy(['debut' => 'ASC'])]
    private Collection $creneaux;

    public function __construct()
    {
        $this->creneaux = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $v): static { $this->nom = $v; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $v): static { $this->type = $v; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): static { $this->description = $v; return $this; }
    public function getMonde(): ?Monde { return $this->monde; }
    public function setMonde(?Monde $m): static { $this->monde = $m; return $this; }
    public function getCapaciteParDefaut(): int { return $this->capaciteParDefaut; }
    public function setCapaciteParDefaut(int $v): static { $this->capaciteParDefaut = $v; return $this; }

    public function getMaxEnfantsParDefaut(): ?int { return $this->maxEnfantsParDefaut; }
    public function setMaxEnfantsParDefaut(?int $v): static { $this->maxEnfantsParDefaut = $v; return $this; }
    public function getAgeMinimum(): ?int { return $this->ageMinimum; }
    public function setAgeMinimum(?int $v): static { $this->ageMinimum = $v; return $this; }
    public function getEnfantsParAdulte(): ?int { return $this->enfantsParAdulte; }
    public function setEnfantsParAdulte(?int $v): static { $this->enfantsParAdulte = $v ?: null; return $this; }
    public function getMaxPersonnesParReservation(): ?int { return $this->maxPersonnesParReservation; }
    public function setMaxPersonnesParReservation(?int $v): static { $this->maxPersonnesParReservation = $v ?: null; return $this; }
    public function getFermetureHeuresAvant(): int { return $this->fermetureHeuresAvant; }
    public function setFermetureHeuresAvant(int $v): static { $this->fermetureHeuresAvant = max(0, $v); return $this; }
    public function getConditions(): ?string { return $this->conditions; }
    public function setConditions(?string $v): static { $this->conditions = $v; return $this; }

    /**
     * Les règles en phrases simples, pour les afficher au visiteur ET dans le back-office.
     * @return list<string>
     */
    public function getReglesLisibles(): array
    {
        $r = [];
        if ($this->ageMinimum) { $r[] = 'À partir de '.$this->ageMinimum.' ans.'; }
        if ($this->enfantsParAdulte) {
            $r[] = $this->enfantsParAdulte === 1
                ? 'Chaque enfant doit être accompagné d\'un adulte.'
                : '1 adulte obligatoire pour '.$this->enfantsParAdulte.' enfants.';
        }
        if ($this->maxPersonnesParReservation) { $r[] = $this->maxPersonnesParReservation.' personnes maximum par réservation.'; }
        if ($this->fermetureHeuresAvant > 0) { $r[] = 'Réservation possible jusqu\'à '.$this->fermetureHeuresAvant.' h avant le début.'; }
        return $r;
    }

    /** @return Collection<int, Creneau> */
    public function getCreneaux(): Collection { return $this->creneaux; }

    public function __toString(): string { return $this->nom; }
}
