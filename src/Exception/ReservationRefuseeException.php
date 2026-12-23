<?php

namespace App\Exception;

/** Une réservation ne respecte pas les règles du créneau. Le message est affiché tel quel au visiteur. */
class ReservationRefuseeException extends \RuntimeException
{
}
