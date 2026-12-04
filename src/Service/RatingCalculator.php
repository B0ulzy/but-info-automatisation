<?php

namespace App\Service;

use App\Entity\Review;

class RatingCalculator
{
    /**
     * Calcule la note moyenne, arrondie à une décimale.
     *
     * @param iterable<Review> $reviews
     *
     * @return float|null null s'il n'y a aucun avis
     */
    public function average(iterable $reviews): ?float
    {
        $sum = 0;
        $count = 0;
        foreach ($reviews as $review) {
            $sum += $review->getRating();
            ++$count;
        }

        if (0 === $count) {
            return null;
        }

        return round($sum / $count, 1);
    }
}
