<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\Test;

/**
 * No element both hides its outline and asks for the focus ring.
 *
 * In Tailwind v4 `outline-hidden` and `outline-none` set `--tw-outline-style`
 * to none, and `focus-visible:outline-2` reads that variable for its style:
 * on the same element the ring is never drawn, whatever the order of the
 * classes. `ds::button` shipped that way until batch 04 and radar and treemap
 * until batch 14, each green in every test and invisible to the eye only
 * because nobody tabbed to it. An element that hides the browser's outline
 * (a dialog panel focused by script, a field whose shell draws the ring)
 * must not carry a ring of its own, and one that draws a ring must not hide
 * the outline; `focus-visible:outline-solid` beside it puts the style back
 * and is allowed.
 *
 * Read from every specimen as rendered, because the class strings are built
 * in PHP from recipes and props, so the source text never shows them whole.
 */
final class FocusRingCancelTest extends TestCase
{
    #[Test]
    public function no_rendered_element_hides_the_outline_its_own_focus_ring_needs(): void
    {
        $found = [];

        foreach (Specimens::all() as $name => $blade) {
            $html = Blade::render($blade, ['errors' => new ViewErrorBag()]);

            foreach (self::offenders($html) as $classes) {
                $found[] = "{$name}: {$classes}";
            }
        }

        $this->assertSame([], array_values(array_unique($found)), "An outline hidden on the element that draws the focus ring:\n  ".implode("\n  ", array_unique($found)));
    }

    #[Test]
    public function the_reader_fails_the_button_batch_04_fixed(): void
    {
        $this->assertCount(1, self::offenders('<button class="focus:outline-hidden focus-visible:outline-2 focus-visible:outline-focus-ring">'));
        $this->assertCount(1, self::offenders('<span tabindex="0" class="outline-none focus-visible:outline-2">'));
        $this->assertCount(1, self::offenders('<input class="max-md:outline-hidden focus-visible:outline-focus-ring">'));
        $this->assertSame([], self::offenders('<button class="focus-visible:outline-2 focus-visible:outline-focus-ring">'));
        $this->assertSame([], self::offenders('<div tabindex="-1" class="outline-hidden">'));
        $this->assertSame([], self::offenders('<a class="outline-hidden focus-visible:outline-solid focus-visible:outline-2">'));
    }

    /** @return list<string> the class attribute of each offending element */
    private static function offenders(string $html): array
    {
        $out = [];
        preg_match_all('/\sclass="([^"]*)"/', $html, $m);

        foreach ($m[1] as $classes) {
            $tokens = preg_split('/\s+/', trim(html_entity_decode($classes)));
            $hides = array_filter($tokens, fn ($t) => (bool) preg_match('/(^|:)outline-(none|hidden)$/', $t)
                && ! preg_match('/(^|:)(group|peer|in|has)-/', $t));
            $rings = array_filter($tokens, fn ($t) => (bool) preg_match('/^(?:[\w-]+:)*focus-visible:(?:[\w-]+:)*-?outline-(?:\d|focus-ring|offset)/', $t));
            $restores = in_array('focus-visible:outline-solid', $tokens, true);

            if ($hides !== [] && $rings !== [] && ! $restores) {
                $out[] = $classes;
            }
        }

        return $out;
    }
}
