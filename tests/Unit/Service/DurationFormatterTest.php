<?php

namespace App\Tests\Unit\Service;

use App\Service\DurationFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DurationFormatterTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function durations(): iterable
    {
        yield 'une minute' => [1, '1 min'];
        yield 'moins d\'une heure' => [45, '45 min'];
        yield 'juste avant une heure' => [59, '59 min'];
        yield 'une heure pile' => [60, '1 h'];
        yield 'une heure et demie' => [90, '1 h 30'];
        yield 'minutes sur deux chiffres' => [125, '2 h 05'];
    }

    #[DataProvider('durations')]
    public function testFormat(int $minutes, string $expected): void
    {
        $this->assertSame($expected, (new DurationFormatter())->format($minutes));
    }
}
