<?php

namespace App\Twig;

use App\Service\Panier;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(private Panier $panier) {}

    public function getFilters(): array
    {
        // {{ 2400|euros }} => « 24,00 € »
        return [
            new TwigFilter('euros', fn (int $centimes) => number_format($centimes / 100, 2, ',', "\u{202F}").' €'),
            // {{ texte|court(90) }} : coupe proprement sur un mot et ajoute « … »
            new TwigFilter('court', function (?string $t, int $max = 90): string {
                $t = trim((string) $t);
                if (mb_strlen($t) <= $max) {
                    return $t;
                }
                $c = mb_substr($t, 0, $max);
                return rtrim(mb_substr($c, 0, (int) (mb_strrpos($c, ' ') ?: $max)), ' ,.;:').'…';
            }),
            // {{ date|date_fr }} « samedi 19 décembre 2026 » · |date_fr('mois') « décembre 2026 » · |date_fr('court') « sam. 19 déc. »
            new TwigFilter('date_fr', function (\DateTimeInterface $d, string $format = 'jour'): string {
                $j = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'][(int) $d->format('N') - 1];
                $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int) $d->format('n') - 1];
                return match ($format) {
                    'mois' => $m.' '.$d->format('Y'),
                    'court' => mb_substr($j, 0, 3).'. '.$d->format('j').' '.['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int) $d->format('n') - 1],
                    default => $j.' '.$d->format('j').' '.$m.' '.$d->format('Y'),
                };
            }),
        ];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('panier_nombre', fn () => $this->panier->nombre())];
    }
}
