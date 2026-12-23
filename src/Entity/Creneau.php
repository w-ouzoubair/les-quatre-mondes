<?php

namespace App\Entity;

use App\Repository\CreneauRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Une date et une heure pour une activité, avec un nombre de places.
 * placesReservees n'est modifié QUE par ReservationService, dans une transaction verrouillée.
 */
#[ORM\Entity(repositoryClass: CreneauRepository::class)]
#[ORM\Index(columns: ['debut'])]
class Creneau
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'creneaux')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Activite $activite = null;

    /** Matin, Après-midi, Journée entière, Nuit... */
    #[ORM\Column(length: 40)]
    private string $libelle = '';

    #[ORM\Column]
    private \DateTimeImmutable $debut;

    #[ORM\Column]
    private \DateTimeImmutable $fin;

    #[ORM\Column]
    #[Assert\Positive]
    private int $capacite = 20;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $placesReservees = 0;

    /** Nombre maximum d'enfants sur ce créneau (vide = pas de limite propre aux enfants). */
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $maxEnfants = null;

    /** Enfants déjà inscrits. Modifié QUE par ReservationService. */
    #[ORM\Column]
    private int $enfantsReserves = 0;

    /** Le gestionnaire peut fermer un créneau (météo, soigneur absent...) sans le supprimer. */
    #[ORM\Column]
    private bool $ouvert = true;

    public function __construct()
    {
        $this->debut = new \DateTimeImmutable();
        $this->fin = new \DateTimeImmutable('+1 hour');
    }

    public function getId(): ?int { return $this->id; }
    public function getActivite(): ?Activite { return $this->activite; }
    public function setActivite(?Activite $a): static { $this->activite = $a; return $this; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $v): static { $this->libelle = $v; return $this; }
    public function getDebut(): \DateTimeImmutable { return $this->debut; }
    public function setDebut(\DateTimeImmutable $v): static { $this->debut = $v; return $this; }
    public function getFin(): \DateTimeImmutable { return $this->fin; }
    public function setFin(\DateTimeImmutable $v): static { $this->fin = $v; return $this; }
    public function getCapacite(): int { return $this->capacite; }
    public function setCapacite(int $v): static { $this->capacite = $v; return $this; }
    public function getPlacesReservees(): int { return $this->placesReservees; }
    public function setPlacesReservees(int $v): static { $this->placesReservees = max(0, $v); return $this; }

    public function getMaxEnfants(): ?int { return $this->maxEnfants; }
    public function setMaxEnfants(?int $v): static { $this->maxEnfants = $v; return $this; }
    public function getEnfantsReserves(): int { return $this->enfantsReserves; }
    public function setEnfantsReserves(int $v): static { $this->enfantsReserves = max(0, $v); return $this; }
    public function isOuvert(): bool { return $this->ouvert; }
    public function setOuvert(bool $v): static { $this->ouvert = $v; return $this; }

    /** null = pas de limite enfants. */
    public function getPlacesEnfantsRestantes(): ?int
    {
        return $this->maxEnfants === null ? null : max(0, min($this->maxEnfants - $this->enfantsReserves, $this->getPlacesRestantes()));
    }

    /** Heure limite de réservation, selon le délai fixé sur l'activité. */
    public function getFinReservations(): \DateTimeImmutable
    {
        return $this->debut->modify('-'.($this->activite?->getFermetureHeuresAvant() ?? 0).' hours');
    }

    /** Réservable maintenant : ouvert, pas complet, pas trop tard. */
    public function isReservable(?\DateTimeImmutable $maintenant = null): bool
    {
        return $this->ouvert && !$this->isComplet() && ($maintenant ?? new \DateTimeImmutable()) < $this->getFinReservations();
    }

    /** Texte court affiché à côté du bouton radio. */
    public function getEtat(): string
    {
        if (!$this->ouvert) { return 'fermé'; }
        if ($this->isComplet()) { return 'complet'; }
        if (new \DateTimeImmutable() >= $this->getFinReservations()) { return 'réservations closes'; }
        $t = $this->getPlacesRestantes().' place'.($this->getPlacesRestantes() > 1 ? 's' : '');
        if (($e = $this->getPlacesEnfantsRestantes()) !== null) {
            $t .= ' (dont '.$e.' enfant'.($e > 1 ? 's' : '').' max)';
        }
        return $t;
    }

    public function getPlacesRestantes(): int
    {
        return max(0, $this->capacite - $this->placesReservees);
    }

    public function isComplet(): bool { return $this->getPlacesRestantes() === 0; }

    /** Plus de 85 % des places prises : affiché sur le tableau de bord du jour. */
    public function isPresquePlein(): bool
    {
        return $this->capacite > 0 && $this->placesReservees / $this->capacite >= 0.85;
    }

    public function __toString(): string
    {
        return sprintf('%s · %s %s', $this->activite?->getNom() ?? '?', $this->debut->format('d/m/Y H:i'), $this->libelle);
    }
}
