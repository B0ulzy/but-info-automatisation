<?php

namespace App\Tests\Unit\Service;

use App\Entity\Review;
use App\Service\RatingCalculator;
use PHPUnit\Framework\TestCase;

class RatingCalculatorTest extends TestCase
{
    private RatingCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new RatingCalculator();
    }

    public function testAverageIsNullWithoutReviews(): void
    {
        $this->assertNull($this->calculator->average([]));
    }

    public function testAverageOfASingleReviewIsItsRating(): void
    {
        $this->assertSame(4.0, $this->calculator->average($this->reviews(4)));
    }

    public function testAverageOfSeveralReviews(): void
    {
        $this->assertSame(4.0, $this->calculator->average($this->reviews(3, 5)));
    }

    public function testAverageIsRoundedToOneDecimal(): void
    {
        // (4 + 5 + 4) / 3 = 4,333…
        $this->assertSame(
            4.3,
            $this->calculator->average($this->reviews(4, 5, 4)),
            'La note moyenne doit être arrondie à une décimale.',
        );
    }

    /**
     * @return list<Review>
     */
    private function reviews(int ...$ratings): array
    {
        return array_map(fn (int $rating) => (new Review())->setRating($rating), $ratings);
    }
}
