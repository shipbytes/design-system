<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * The tip describes the element that takes focus. Until 2.0 the
 * aria-describedby sat on the component's own `contents` wrapper, which
 * nothing focuses, so no trigger was ever described.
 */
final class TooltipTest extends TestCase
{
    private function tipId(string $html): string
    {
        preg_match('/id="(ds-tip-[0-9a-f]{8})"/', $html, $m);

        return $m[1];
    }

    #[Test]
    public function the_focusable_trigger_carries_the_description(): void
    {
        $html = Blade::render('<x-ds::tooltip text="Delete this report"><x-ds::button :icon-only="true" aria-label="Delete" x-on:click="n > 1 && go()">X</x-ds::button></x-ds::tooltip>');
        $id = $this->tipId($html);

        $this->assertStringContainsString('<button aria-describedby="'.$id.'"', $html);
        // A closing angle bracket inside a quoted value does not end the tag.
        $this->assertStringContainsString('x-on:click="n > 1 && go()"', $html);
        $this->assertStringNotContainsString('class="contents" aria-describedby', $html);
    }

    #[Test]
    public function the_first_focusable_element_inside_a_wrapper_is_described_and_keeps_its_own_ids(): void
    {
        $html = Blade::render('<x-ds::tooltip text="Has"><div class="flex"><span>Icon</span><button aria-describedby="note">B</button></div></x-ds::tooltip>');

        $this->assertStringContainsString('<button aria-describedby="note '.$this->tipId($html).'">', $html);
        $this->assertStringContainsString('<div class="flex">', $html);
    }

    #[Test]
    public function a_tip_that_repeats_the_name_does_not_describe(): void
    {
        $byLabel = Blade::render('<x-ds::tooltip text="Ana, online"><span tabindex="0" role="img" aria-label="Ana, online">A</span></x-ds::tooltip>');
        $byProp = Blade::render('<x-ds::tooltip text="Bold" :describe="false"><button>B</button></x-ds::tooltip>');

        $this->assertStringNotContainsString('aria-describedby', $byLabel);
        $this->assertStringNotContainsString('aria-describedby', $byProp);
        $this->assertStringContainsString('role="tooltip"', $byProp);
    }

    #[Test]
    public function with_nothing_focusable_the_first_element_takes_it_and_plain_text_takes_none(): void
    {
        $first = Blade::render('<x-ds::tooltip text="T"><span class="x">a</span></x-ds::tooltip>');
        $text = Blade::render('<x-ds::tooltip text="T">just words</x-ds::tooltip>');

        $this->assertStringContainsString('<span aria-describedby="'.$this->tipId($first).'" class="x">', $first);
        $this->assertStringNotContainsString('aria-describedby', $text);
    }
}
