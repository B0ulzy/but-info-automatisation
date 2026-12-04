<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Game;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GameTest extends TestCase
{
    /**
     * @return iterable<string, array{int, bool}>
     */
    public static function playerCounts(): iterable
    {
        yield 'en dessous du minimum' => [1, false];
        yield 'au minimum' => [2, true];
        yield 'entre les deux' => [3, true];
        yield 'au maximum' => [4, true];
        yield 'au-dessus du maximum' => [5, false];
    }

    #[DataProvider('playerCounts')]
    public function testIsSuitableFor(int $playerCount, bool $expected): void
    {
        $game = (new Game())->setMinPlayers(2)->setMaxPlayers(4);

        $this->assertSame($expected, $game->isSuitableFor($playerCount));
    }
}
