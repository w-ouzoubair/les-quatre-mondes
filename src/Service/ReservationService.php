<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\Creneau;
use App\Entity\LigneCommande;
use App\Entity\User;
use App\Exception\ReservationRefuseeException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Crée les commandes et réserve les places SANS JAMAIS vendre plus que la capacité d'un créneau.
 *
 * Comment : tout se passe dans une transaction. Chaque créneau est relu en base avec un verrou
 * (SELECT ... FOR UPDATE). Si deux visiteurs réservent en même temps, le second attend que le
 * premier ait fini, puis voit le nombre de places à jour. Si une seule règle échoue, rien n'est enregistré.
 * Les règles elles-mêmes sont dans ReglesReservation.
 */
class ReservationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private WorkflowInterface $commandeStateMachine,
        private ReglesReservation $regles,
    ) {}

    /**
     * @param list<array{produit: \App\Entity\Produit, creneau: ?Creneau, quantite: int}> $lignesPanier
     * @throws ReservationRefuseeException
     */
    public function creerCommande(User $client, array $lignesPanier): Commande
    {
        if ($lignesPanier === []) {
            throw new \LogicException('Le panier est vide.');
        }

        return $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($client, $lignesPanier): Commande {
            $commande = (new Commande())->setClient($client);
            /** @var array<int, array{creneau: Creneau, places: int, adultes: int, enfants: int}> $groupes */
            $groupes = [];

            foreach ($lignesPanier as $l) {
                $ligne = (new LigneCommande())->setProduit($l['produit'])->setQuantite($l['quantite'])->setChoix($l['choix'] ?? null);
                if ($l['produit']->necessiteCreneau()) {
                    $creneau = $l['creneau'] ?? throw new \LogicException('Créneau manquant pour '.$l['produit']->getNom());
                    $ligne->setCreneau($creneau);
                    $g = &$groupes[$creneau->getId()];
                    $g ??= ['creneau' => $creneau, 'places' => 0, 'adultes' => 0, 'enfants' => 0];
                    $g['places'] += $ligne->getPlacesConsommees();
                    $g['adultes'] += $ligne->getAdultes();
                    $g['enfants'] += $ligne->getEnfants();
                    unset($g);
                }
                $commande->addLigne($ligne);
            }

            // Un créneau à la fois : relecture verrouillée, vérification de TOUTES les règles
            // sur le groupe entier (places, enfants, encadrement, délai), puis réservation.
            foreach ($groupes as $g) {
                $creneau = $g['creneau'];
                $em->refresh($creneau, LockMode::PESSIMISTIC_WRITE);
                $this->regles->verifier($creneau, $g['places'], $g['adultes'], $g['enfants']);
                $creneau->setPlacesReservees($creneau->getPlacesReservees() + $g['places']);
                $creneau->setEnfantsReserves($creneau->getEnfantsReserves() + $g['enfants']);
            }

            $em->persist($commande);
            return $commande; // wrapInTransaction fait le flush et le commit
        });
    }

    /** Paiement SIMULÉ : aucune donnée bancaire. Le Workflow refuse de payer une commande annulée. */
    public function payer(Commande $commande): void
    {
        if (!$this->commandeStateMachine->can($commande, 'payer')) {
            throw new \LogicException('Cette commande ne peut plus être payée.');
        }
        $this->commandeStateMachine->apply($commande, 'payer');
        $commande->setPayeeLe(new \DateTimeImmutable());
        $this->em->flush();
    }

    /** Annulation d'une commande non payée : les places sont rendues aux créneaux. */
    public function annuler(Commande $commande): void
    {
        if (!$this->commandeStateMachine->can($commande, 'annuler')) {
            throw new \LogicException('Cette commande ne peut pas être annulée.');
        }
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commande): void {
            foreach ($commande->getLignes() as $ligne) {
                if ($creneau = $ligne->getCreneau()) {
                    $em->refresh($creneau, LockMode::PESSIMISTIC_WRITE);
                    $creneau->setPlacesReservees($creneau->getPlacesReservees() - $ligne->getPlacesConsommees());
                    $creneau->setEnfantsReserves($creneau->getEnfantsReserves() - $ligne->getEnfants());
                    $em->flush();
                }
            }
            $this->commandeStateMachine->apply($commande, 'annuler');
        });
    }
}
