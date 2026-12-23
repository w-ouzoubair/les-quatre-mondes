<?php

namespace App\Exception;

use App\Entity\Creneau;

class PlacesInsuffisantesException extends ReservationRefuseeException
{
    public function __construct(public readonly Creneau $creneau, public readonly int $demandees)
    {
        parent::__construct(sprintf(
            'Il ne reste que %d place(s) pour « %s » le %s (vous en demandez %d).',
            $creneau->getPlacesRestantes(),
            $creneau->getActivite()?->getNom(),
            $creneau->getDebut()->format('d/m à H\hi'),
            $demandees
        ));
    }
}
