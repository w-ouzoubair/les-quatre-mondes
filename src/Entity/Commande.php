<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une commande regroupe billets, nuits, activités et boutique dans UN seul panier.
 * Son statut est piloté par le composant Workflow (config/packages/workflow.yaml) :
 * en_attente -> payee -> remboursee, ou en_attente -> annulee.
 */
#[ORM\Entity(repositoryClass: CommandeRepository::class)]
class Commande
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $numero;

    #[ORM\ManyToOne(inversedBy: 'commandes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $client = null;

    /** Lu et écrit par le Workflow : ne pas le modifier à la main. */
    #[ORM\Column(length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $payeeLe = null;

    /** Total TTC en centimes, figé à la création. */
    #[ORM\Column]
    private int $total = 0;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
        $this->creeLe = new \DateTimeImmutable();
        $this->numero = 'Q4M-'.$this->creeLe->format('Y').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    public function getId(): ?int { return $this->id; }
    public function getNumero(): string { return $this->numero; }
    public function getClient(): ?User { return $this->client; }
    public function setClient(?User $u): static { $this->client = $u; return $this; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $s): static { $this->statut = $s; return $this; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function getPayeeLe(): ?\DateTimeImmutable { return $this->payeeLe; }
    public function setPayeeLe(?\DateTimeImmutable $d): static { $this->payeeLe = $d; return $this; }
    public function getTotal(): int { return $this->total; }

    /** @return Collection<int, LigneCommande> */
    public function getLignes(): Collection { return $this->lignes; }

    public function addLigne(LigneCommande $l): static
    {
        if (!$this->lignes->contains($l)) {
            $this->lignes->add($l);
            $l->setCommande($this);
            $this->recalculer();
        }
        return $this;
    }

    public function recalculer(): void
    {
        $this->total = 0;
        foreach ($this->lignes as $l) {
            $this->total += $l->getSousTotal();
        }
    }

    public function getStatutLibelle(): string
    {
        return ['en_attente' => 'En attente de paiement', 'payee' => 'Payée', 'annulee' => 'Annulée', 'remboursee' => 'Remboursée'][$this->statut] ?? $this->statut;
    }

    public function __toString(): string { return $this->numero; }
}
