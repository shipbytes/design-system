<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\Test;

/**
 * The theme's own looping animations run only where motion is allowed.
 *
 * test-tokens.mjs holds every `transition` and `animate-*` utility in the
 * views to `motion-safe:`, but the theme adds loops of its own under other
 * names (`shimmer`, `skeleton-shimmer`, the four `loader-*`, `marquee`,
 * `progress-indeterminate`), which that scan, reading source text, cannot
 * tell from the same words used as option values. Read here from every
 * rendered specimen, where a word in a class attribute is a class.
 */
final class MotionUtilitiesTest extends TestCase
{
    private const LOOPS = ['shimmer', 'skeleton-shimmer', 'loader-dots', 'loader-bars', 'loader-pulse', 'loader-morph', 'marquee', 'progress-indeterminate'];

    #[Test]
    public function every_looping_theme_animation_is_motion_safe(): void
    {
        $found = [];
        $seen = [];

        foreach (Specimens::all() as $name => $blade) {
            $html = Blade::render($blade, ['errors' => new ViewErrorBag()]);
            preg_match_all('/\sclass="([^"]*)"/', $html, $m);

            foreach ($m[1] as $classes) {
                foreach (preg_split('/\s+/', trim($classes)) as $token) {
                    $parts = explode(':', $token);
                    $utility = array_pop($parts);

                    if (in_array($utility, self::LOOPS, true)) {
                        $seen[$utility] = true;
                        if (! in_array('motion-safe', $parts, true)) {
                            $found[] = "{$name}: {$token}";
                        }
                    }
                }
            }
        }

        // Proof the specimens reach the loops at all, so a pass means something.
        $this->assertGreaterThanOrEqual(6, count($seen), 'the specimens render fewer of the looping utilities than expected: '.implode(', ', array_keys($seen)));
        $this->assertSame([], array_values(array_unique($found)), "A looping animation that runs under reduced motion:\n  ".implode("\n  ", array_unique($found)));
    }
}
