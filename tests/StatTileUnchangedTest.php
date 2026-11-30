<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * `roll` was added to ds::stat-tile in batch 21, and every tile without it
 * must render exactly as it did before: byte for byte, the count-up script
 * included. The fixture was written from the view before the prop existed.
 */
final class StatTileUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'specimen' => Specimens::all()['stat-tile/all'],
            'no count-up, not numeric' => '<x-ds::stat-tile label="Status" value="—" :countUp="false" caption="Nothing yet" />',
            'a float' => '<x-ds::stat-tile label="Rate" value="3.25" :delta="0.5" />',
            'roll passed as false' => '<x-ds::stat-tile label="Users" value="2847" :roll="false" />',
        ];
    }

    #[Test]
    public function every_stat_tile_without_roll_renders_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/stat-tile-1x.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".Blade::render($blade)."\n";
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }
}
