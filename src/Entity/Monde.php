<?php

namespace App\Entity;

use App\Repository\MondeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un des quatre mondes. Il porte DEUX textes : un pour le parcours Visite (adultes),
 * un pour le parcours Explorateur (enfants). C'est la même donnée, affichée deux fois.
 */
#[ORM\Entity(repositoryClass: MondeRepository::class)]
class Monde
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $nom = '';

    #[ORM\Column(length: 40, unique: true)]
    private string $slug = '';

    /** Couleur d'accent du monde (#1F4E79...) : petites touches seulement, jamais en fond plein. */
    #[ORM\Column(length: 7)]
    private string $couleur = '#1F3D2B';

    /** Relation à l'animal : « Contempler », « Observer de loin »... */
    #[ORM\Column(length: 60)]
    private string $verbe = '';

    #[ORM\Column]
    private int $ordre = 0;

    /** Texte du parcours Visite (vouvoiement, informatif). */
    #[ORM\Column(type: Types::TEXT)]
    private string $texteVisite = '';

    /** Accroche de mission du parcours Explorateur (tutoiement, court). */
    #[ORM\Column(length: 120)]
    private string $geste = '';

    /** Consigne de la mission lue à voix haute dans le carnet vivant. */
    #[ORM\Column(type: Types::TEXT)]
    private string $consigne = '';

    /** Ce que l'enfant retient, affiché avec le tampon. */
    #[ORM\Column(type: Types::TEXT)]
    private string $lecon = '';

    // ---------- Pages « monde » (maquettes Aquarium… et « Le monde de l'eau ») ----------

    /** Grande photo du haut de page (envoyée dans le back-office, dossier public/uploads/mondes). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    /** Petite photo à droite de la grande. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoSecondaire = null;

    /** Nom affiché aux enfants : « Le monde de l'eau ». */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $nomEnfant = null;

    /** Phrase d'accroche adulte, sous le titre. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $accroche = null;

    /** « À savoir avant votre passage » : une information par ligne. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $infosPratiques = null;

    /** « Le saviez-vous ? » */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $faitEtonnant = null;

    /** Tampon gagné par l'enfant en fin de mission (« Plongeur »). */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $tampon = null;

    // ---------- Ajouts maquettes V2 (photos du groupe, mascottes, missions) ----------

    /** Nom de la page adulte : « Aquarium », « Ferme & montagne »… (le nom du monde reste utilisé dans la billetterie). */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $nomVisite = null;

    /** Étiquette courte sous la mascotte du carnet : « Aquarium », « Ferme », « Savane », « Serre ». */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $etiquette = null;

    /** Photo des cartes (accueil Visite, « Explorez les autres mondes »). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoCarte = null;

    /** Mascotte des affiches enfants (image détourée dans public/uploads/mascottes). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $mascotteImage = null;

    /** « Tessa la tortue » */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $mascotteNom = null;

    /** « Viens nager avec moi ! » */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $mascotteInvitation = null;

    /** Bulle de la mascotte : « Bloup, bloup ! ». */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $bulle = null;

    /** Bouton sous la mascotte : « Éclate la bulle ». */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $boutonBulle = null;

    /** Pop-up « Le secret de ta mascotte ». */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $secretMascotte = null;

    /** Les 3 étapes de la mission surprise, une par ligne. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $etapesMission = null;

    /** @var Collection<int, Observation> */
    #[ORM\OneToMany(targetEntity: Observation::class, mappedBy: 'monde', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => 'ASC'])]
    private Collection $observations;

    /** @var Collection<int, Animal> */
    #[ORM\OneToMany(targetEntity: Animal::class, mappedBy: 'monde', cascade: ['persist'])]
    private Collection $animaux;

    public function __construct()
    {
        $this->animaux = new ArrayCollection();
        $this->observations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $v): static { $this->nom = $v; return $this; }
    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $v): static { $this->slug = $v; return $this; }
    public function getCouleur(): string { return $this->couleur; }
    public function setCouleur(string $v): static { $this->couleur = $v; return $this; }
    public function getVerbe(): string { return $this->verbe; }
    public function setVerbe(string $v): static { $this->verbe = $v; return $this; }
    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $v): static { $this->ordre = $v; return $this; }
    public function getTexteVisite(): string { return $this->texteVisite; }
    public function setTexteVisite(string $v): static { $this->texteVisite = $v; return $this; }
    public function getGeste(): string { return $this->geste; }
    public function setGeste(string $v): static { $this->geste = $v; return $this; }
    public function getConsigne(): string { return $this->consigne; }
    public function setConsigne(string $v): static { $this->consigne = $v; return $this; }
    public function getLecon(): string { return $this->lecon; }
    public function setLecon(string $v): static { $this->lecon = $v; return $this; }

    /** @return Collection<int, Animal> */
    public function getAnimaux(): Collection { return $this->animaux; }

    public function addAnimal(Animal $a): static
    {
        if (!$this->animaux->contains($a)) {
            $this->animaux->add($a);
            $a->setMonde($this);
        }
        return $this;
    }

    public function getPhoto(): ?string { return $this->photo; }
    public function setPhoto(?string $v): static { $this->photo = $v; return $this; }
    public function getPhotoSecondaire(): ?string { return $this->photoSecondaire; }
    public function setPhotoSecondaire(?string $v): static { $this->photoSecondaire = $v; return $this; }
    public function getNomEnfant(): ?string { return $this->nomEnfant; }
    public function setNomEnfant(?string $v): static { $this->nomEnfant = $v; return $this; }
    public function getAccroche(): ?string { return $this->accroche; }
    public function setAccroche(?string $v): static { $this->accroche = $v; return $this; }
    public function getInfosPratiques(): ?string { return $this->infosPratiques; }
    public function setInfosPratiques(?string $v): static { $this->infosPratiques = $v; return $this; }
    /** @return list<string> */
    public function getListeInfos(): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->infosPratiques)))); }
    public function getFaitEtonnant(): ?string { return $this->faitEtonnant; }
    public function setFaitEtonnant(?string $v): static { $this->faitEtonnant = $v; return $this; }
    public function getTampon(): ?string { return $this->tampon; }
    public function setTampon(?string $v): static { $this->tampon = $v; return $this; }

    public function getNomVisite(): ?string { return $this->nomVisite; }
    public function setNomVisite(?string $v): static { $this->nomVisite = $v; return $this; }
    /** Le nom à afficher aux adultes. */
    public function getTitreVisite(): string { return $this->nomVisite ?: $this->nom; }
    public function getEtiquette(): ?string { return $this->etiquette; }
    public function setEtiquette(?string $v): static { $this->etiquette = $v; return $this; }
    public function getPhotoCarte(): ?string { return $this->photoCarte; }
    public function setPhotoCarte(?string $v): static { $this->photoCarte = $v; return $this; }
    public function getMascotteImage(): ?string { return $this->mascotteImage; }
    public function setMascotteImage(?string $v): static { $this->mascotteImage = $v; return $this; }
    public function getMascotteNom(): ?string { return $this->mascotteNom; }
    public function setMascotteNom(?string $v): static { $this->mascotteNom = $v; return $this; }
    public function getMascotteInvitation(): ?string { return $this->mascotteInvitation; }
    public function setMascotteInvitation(?string $v): static { $this->mascotteInvitation = $v; return $this; }
    /** Le vrai animal qui a inspiré la mascotte (« Tessa la tortue » → l'animal du monde dont le nom contient « tortue »). */
    public function getAnimalReel(): ?Animal
    {
        $mot = $this->mascotteNom ? mb_strtolower(preg_replace('/^.*\s(le|la|l\')\s?/u', '', $this->mascotteNom)) : null;
        if (!$mot) {
            return null;
        }
        $racine = mb_substr($mot, 0, max(4, mb_strlen($mot) - 1));   // « papillon » trouve aussi « papillons »
        foreach ($this->animaux as $a) {
            if (str_contains(mb_strtolower($a->getNom()), $racine)) {
                return $a;
            }
        }
        return null;
    }
    public function getBulle(): ?string { return $this->bulle; }
    public function setBulle(?string $v): static { $this->bulle = $v; return $this; }
    public function getBoutonBulle(): ?string { return $this->boutonBulle; }
    public function setBoutonBulle(?string $v): static { $this->boutonBulle = $v; return $this; }
    public function getSecretMascotte(): ?string { return $this->secretMascotte; }
    public function setSecretMascotte(?string $v): static { $this->secretMascotte = $v; return $this; }
    public function getEtapesMission(): ?string { return $this->etapesMission; }
    public function setEtapesMission(?string $v): static { $this->etapesMission = $v; return $this; }
    /** @return list<string> */
    public function getListeEtapes(): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->etapesMission)))); }

    /** @return Collection<int, Observation> */
    public function getObservations(): Collection { return $this->observations; }
    public function addObservation(Observation $o): static
    {
        if (!$this->observations->contains($o)) {
            $this->observations->add($o);
            $o->setMonde($this);
        }
        return $this;
    }
    public function removeObservation(Observation $o): static { $this->observations->removeElement($o); return $this; }

    public function __toString(): string { return $this->nom; }
}
