<?php

namespace App\Service;

use Twig\Attribute\AsTwigFilter;

class DurationFormatter
{
    /**
     * Formate une durée en minutes : 45 donne « 45 min », 90 donne « 1 h 30 ».
     *
     * Dans Twig, la méthode sert de filtre : {{ game.durationMinutes|duration }}
     */
    #[AsTwigFilter('duration')]
    public function format(int $minutes): string
    {
        if ($minutes < 60) {
            return sprintf('%d min', $minutes);
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if (0 === $remainingMinutes) {
            return sprintf('%d h', $hours);
        }

        return sprintf('%d h %02d', $hours, $remainingMinutes);
    }
}
