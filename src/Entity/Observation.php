<?php

namespace App\Entity;

use App\Repository\ObservationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un point d'observation d'un monde (maquettes « 01 / Les observations » et « Que vas-tu trouver ? ») :
 * même photo pour les deux parcours, un repère pour les adultes, une phrase courte pour les enfants.
 */
#[ORM\Entity(repositoryClass: ObservationRepository::class)]
class Observation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'observations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Monde $monde = null;

    /** « Raies & requins » */
    #[ORM\Column(length: 80)]
    private string $titre = '';

    /** Repère adulte : « Bassin principal ». Le numéro 01, 02… est ajouté à l'affichage. */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $repere = null;

    /** Phrase enfant : « Va voir les manchots ». */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $texteEnfant = null;

    /** Fichier dans public/uploads/observations. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column]
    private int $ordre = 0;

    public function getId(): ?int { return $this->id; }
    public function getMonde(): ?Monde { return $this->monde; }
    public function setMonde(?Monde $m): static { $this->monde = $m; return $this; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $v): static { $this->titre = $v; return $this; }
    public function getRepere(): ?string { return $this->repere; }
    public function setRepere(?string $v): static { $this->repere = $v; return $this; }
    public function getTexteEnfant(): ?string { return $this->texteEnfant; }
    public function setTexteEnfant(?string $v): static { $this->texteEnfant = $v; return $this; }
    public function getPhoto(): ?string { return $this->photo; }
    public function setPhoto(?string $v): static { $this->photo = $v; return $this; }
    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $v): static { $this->ordre = $v; return $this; }
    public function __toString(): string { return $this->titre; }
}
