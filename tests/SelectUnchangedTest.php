<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 30B taught ds::select to pass on the attributes a host gives it
 * (wire:model, aria-label, required, form) and added `hideLabel`. A select
 * given none of them must render exactly as in 1.x: the fixture was written
 * from the view before the change. Random ids are normalised; nothing else is.
 */
final class SelectUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'specimen' => Specimens::all()['select/all'],
            'no label' => '<x-ds::select name="per_page" :options="[10 => \'10\', 25 => \'25\']" value="25" />',
            'class' => '<x-ds::select name="tz" label="Time zone" :options="[\'utc\' => \'UTC\']" class="w-48" />',
            'explicit id' => '<x-ds::select id="country" name="country" label="Country" :options="[\'gb\' => \'United Kingdom\']" />',
            'hideLabel passed as false' => '<x-ds::select name="tz" label="Time zone" :options="[\'utc\' => \'UTC\']" :hideLabel="false" />',
        ];
    }

    public static function render(string $blade): string
    {
        return preg_replace('/ds-[0-9a-f]{8}/', 'ds-ID', Blade::render($blade));
    }

    public static function rendered(): string
    {
        $rendered = '';
        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".self::render($blade)."\n";
        }

        return $rendered;
    }

    #[Test]
    public function every_select_without_the_new_attributes_renders_exactly_as_before(): void
    {
        // One deliberate change since (batch 30C): choosing a different
        // option fires a bubbling `change` from the hidden input. Applied to
        // the fixture's option clicks, so everything else is held byte for byte.
        $before = preg_replace_callback(
            '/@click="value = (&quot;.*?&quot;|[^;]+); label = (&quot;.*?&quot;); open = false"/',
            fn ($m) => '@click="if (value !== '.$m[1].') { value = '.$m[1].'; label = '.$m[2].'; $nextTick(() => $root.querySelector(\':scope > input[type=hidden]\').dispatchEvent(new CustomEvent(\'change\', { bubbles: true, detail: '.$m[1].' }))) } open = false"',
            file_get_contents(__DIR__.'/Fixtures/select-1x.html'),
        );

        $this->assertSame($before, self::rendered());
    }
}
