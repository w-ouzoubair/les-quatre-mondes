<?php

namespace App\Entity;

use App\Repository\AnimalRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un seul enregistrement par animal, avec un texte Visite et un texte Explorateur.
 */
#[ORM\Entity(repositoryClass: AnimalRepository::class)]
class Animal
{
    public const CONTINENTS = ['afrique' => 'Afrique', 'amerique' => 'Amérique', 'asie' => 'Asie', 'europe' => 'Europe', 'oceanie' => 'Océanie'];
    /** Famille de la carte à collectionner, déduite du monde. */
    public const TYPES_CARTE = ['abysses' => 'Eau', 'sentiers' => 'Ferme', 'plaine' => 'Savane', 'canopee' => 'Serre'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $nom = '';

    #[ORM\ManyToOne(inversedBy: 'animaux')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Monde $monde = null;

    /** Parcours Visite : informatif, vouvoiement. */
    #[ORM\Column(type: Types::TEXT)]
    private string $texteVisite = '';

    /** Parcours Explorateur : un seul fait étonnant, tutoiement. */
    #[ORM\Column(type: Types::TEXT)]
    private string $texteExplorateur = '';

    /** Horaires de nourrissage affichés côté Visite (ex. « 11 h et 16 h »). */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $nourrissage = null;

    /** L'hiver, l'animal est-il visible dans un bâtiment chauffé ? */
    #[ORM\Column]
    private bool $visibleEnInterieur = false;

    // ---------- Jeux du parcours Explorateur (tout est modifiable dans le back-office) ----------

    /** Illustration de secours quand il n'y a pas encore de photo. */
    #[ORM\Column(length: 16)]
    private string $emoji = '🐾';

    /** Couleur de l'animal (fond des vignettes ; couleur des ailes dans le memory). */
    #[ORM\Column(length: 7)]
    private string $couleur = '#C8692E';

    /** Nom du fichier photo dans public/uploads/animaux (envoyé depuis le back-office). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    /** Nom du fichier son (cri enregistré) dans public/uploads/sons. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $son = null;

    /** Cri écrit (« Rooaarr ! ») : lu par la synthèse vocale s'il n'y a pas de fichier son. Vide = pas dans « Qui fait ce bruit ? ». */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $cri = null;

    /** Continent d'origine pour « D'où je viens ? ». Vide = pas dans ce jeu. */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $continent = null;

    /** L'histoire racontée à l'enfant (« Je suis l'animal le plus grand du monde… »). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $histoire = null;

    #[ORM\Column]
    private bool $dansLeMemory = false;

    /** Pour que les jeux disent « la girafe » et « le lion ». */
    #[ORM\Column]
    private bool $feminin = false;

    /** Code imprimé sous le QR code caché près de l'enclos. Vide = pas de carte à collectionner. */
    #[ORM\Column(length: 20, unique: true, nullable: true)]
    private ?string $codeCarte = null;

    #[ORM\Column(nullable: true)]
    private ?int $pointsDeVie = null;

    /** « 60 cm · 3 kg » */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $gabarit = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $pays = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $mange = null;

    /** Le super-pouvoir de la carte, ex. « Plongeon éclair ». */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $pouvoir = null;

    #[ORM\Column(nullable: true)]
    private ?int $forcePouvoir = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $pouvoirDescription = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $faiblesse = null;

    /** Rareté de la carte, de 1 à 3 étoiles. */
    #[ORM\Column]
    private int $rarete = 1;

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $v): static { $this->nom = $v; return $this; }
    public function getMonde(): ?Monde { return $this->monde; }
    public function setMonde(?Monde $m): static { $this->monde = $m; return $this; }
    public function getTexteVisite(): string { return $this->texteVisite; }
    public function setTexteVisite(string $v): static { $this->texteVisite = $v; return $this; }
    public function getTexteExplorateur(): string { return $this->texteExplorateur; }
    public function setTexteExplorateur(string $v): static { $this->texteExplorateur = $v; return $this; }
    public function getNourrissage(): ?string { return $this->nourrissage; }
    public function setNourrissage(?string $v): static { $this->nourrissage = $v; return $this; }
    public function isVisibleEnInterieur(): bool { return $this->visibleEnInterieur; }
    public function setVisibleEnInterieur(bool $v): static { $this->visibleEnInterieur = $v; return $this; }

    public function getEmoji(): string { return $this->emoji; }
    public function setEmoji(string $v): static { $this->emoji = $v; return $this; }
    public function getCouleur(): string { return $this->couleur; }
    public function setCouleur(string $v): static { $this->couleur = $v; return $this; }
    public function getPhoto(): ?string { return $this->photo; }
    public function setPhoto(?string $v): static { $this->photo = $v; return $this; }
    public function getSon(): ?string { return $this->son; }
    public function setSon(?string $v): static { $this->son = $v; return $this; }
    public function getCri(): ?string { return $this->cri; }
    public function setCri(?string $v): static { $this->cri = $v; return $this; }
    public function getContinent(): ?string { return $this->continent; }
    public function setContinent(?string $v): static { $this->continent = $v; return $this; }
    public function getContinentNom(): ?string { return self::CONTINENTS[$this->continent] ?? null; }
    public function getHistoire(): ?string { return $this->histoire; }
    public function setHistoire(?string $v): static { $this->histoire = $v; return $this; }
    public function isDansLeMemory(): bool { return $this->dansLeMemory; }
    public function setDansLeMemory(bool $v): static { $this->dansLeMemory = $v; return $this; }
    public function isFeminin(): bool { return $this->feminin; }
    public function setFeminin(bool $v): static { $this->feminin = $v; return $this; }
    public function getCodeCarte(): ?string { return $this->codeCarte; }
    public function setCodeCarte(?string $v): static { $this->codeCarte = $v ? mb_strtoupper(trim($v)) : null; return $this; }
    public function getPointsDeVie(): ?int { return $this->pointsDeVie; }
    public function setPointsDeVie(?int $v): static { $this->pointsDeVie = $v; return $this; }
    public function getGabarit(): ?string { return $this->gabarit; }
    public function setGabarit(?string $v): static { $this->gabarit = $v; return $this; }
    public function getPays(): ?string { return $this->pays; }
    public function setPays(?string $v): static { $this->pays = $v; return $this; }
    public function getMange(): ?string { return $this->mange; }
    public function setMange(?string $v): static { $this->mange = $v; return $this; }
    public function getPouvoir(): ?string { return $this->pouvoir; }
    public function setPouvoir(?string $v): static { $this->pouvoir = $v; return $this; }
    public function getForcePouvoir(): ?int { return $this->forcePouvoir; }
    public function setForcePouvoir(?int $v): static { $this->forcePouvoir = $v; return $this; }
    public function getPouvoirDescription(): ?string { return $this->pouvoirDescription; }
    public function setPouvoirDescription(?string $v): static { $this->pouvoirDescription = $v; return $this; }
    public function getFaiblesse(): ?string { return $this->faiblesse; }
    public function setFaiblesse(?string $v): static { $this->faiblesse = $v; return $this; }
    public function getRarete(): int { return $this->rarete; }
    public function setRarete(int $v): static { $this->rarete = max(1, min(3, $v)); return $this; }
    public function getTypeCarte(): string { return self::TYPES_CARTE[$this->monde?->getSlug()] ?? 'Parc'; }

    public function __toString(): string { return $this->nom; }
}
