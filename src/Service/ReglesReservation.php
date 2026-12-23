<?php

namespace App\Service;

use App\Entity\Creneau;
use App\Exception\PlacesInsuffisantesException;
use App\Exception\ReservationRefuseeException;

/**
 * Toutes les règles d'une réservation sur un créneau, au même endroit.
 * Appelées deux fois : à l'ajout au panier (pour prévenir le visiteur tout de suite)
 * et à la validation de la commande (dans la transaction verrouillée, c'est celle qui fait foi).
 *
 * Un « groupe » = toutes les lignes d'un même panier ou d'une même commande sur ce créneau :
 * un visiteur, c'est 1 ou plusieurs personnes.
 */
class ReglesReservation
{
    /** @throws ReservationRefuseeException */
    public function verifier(Creneau $creneau, int $places, int $adultes, int $enfants, ?\DateTimeImmutable $maintenant = null): void
    {
        $activite = $creneau->getActivite();
        $nom = sprintf('« %s » le %s', $activite?->getNom(), $creneau->getDebut()->format('d/m à H\hi'));

        if (!$creneau->isOuvert()) {
            throw new ReservationRefuseeException("Le créneau $nom est fermé à la réservation.");
        }
        if (($maintenant ?? new \DateTimeImmutable()) >= $creneau->getFinReservations()) {
            throw new ReservationRefuseeException("Les réservations pour $nom sont closes.");
        }
        if ($places > $creneau->getPlacesRestantes()) {
            throw new PlacesInsuffisantesException($creneau, $places);
        }
        if ($creneau->getMaxEnfants() !== null && $creneau->getEnfantsReserves() + $enfants > $creneau->getMaxEnfants()) {
            throw new ReservationRefuseeException(sprintf(
                'Il ne reste que %d place(s) enfant pour %s (vous en demandez %d).',
                max(0, $creneau->getMaxEnfants() - $creneau->getEnfantsReserves()), $nom, $enfants
            ));
        }
        if (!$activite) {
            return;
        }
        if ($activite->getMaxPersonnesParReservation() !== null && $adultes + $enfants > $activite->getMaxPersonnesParReservation()) {
            throw new ReservationRefuseeException(sprintf(
                '%d personnes maximum par réservation pour « %s ».', $activite->getMaxPersonnesParReservation(), $activite->getNom()
            ));
        }
        $ratio = $activite->getEnfantsParAdulte();
        if ($ratio !== null && $enfants > 0 && $adultes * $ratio < $enfants) {
            throw new ReservationRefuseeException(sprintf(
                '« %s » : il faut au moins %d adulte(s) pour %d enfant(s) (1 adulte pour %d enfant%s).',
                $activite->getNom(), (int) ceil($enfants / $ratio), $enfants, $ratio, $ratio > 1 ? 's' : ''
            ));
        }
    }
}
