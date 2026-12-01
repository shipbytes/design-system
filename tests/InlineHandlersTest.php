<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\Test;

/**
 * No component prints an inline event handler, and every inline script a
 * component prints carries the page's nonce.
 *
 * A Content Security Policy without 'unsafe-inline' refuses an `onclick`
 * (and every other `on…` attribute) and any `<script>` without the nonce.
 * Until batch 30D the alert's and upgrade prompt's ✕, the filter chip's
 * remove, the filter bar's reset, the ticker's pause and the colour picker's
 * two fields were inline handlers; they are data attributes now, read by the
 * core's document listener (resources/js/press.js). The behaviour suite runs
 * every specimen under a nonce-only policy in a browser; this is the fast,
 * exhaustive half, over every specimen and every block as rendered.
 */
final class InlineHandlersTest extends TestCase
{
    #[Test]
    public function no_rendered_specimen_or_block_carries_an_inline_event_handler(): void
    {
        $found = [];

        foreach (self::rendered() as $name => $html) {
            foreach (self::handlers($html) as $handler) {
                $found[] = "{$name}: {$handler}";
            }
        }

        $this->assertSame([], array_values(array_unique($found)), "An inline event handler, which a strict Content Security Policy refuses:\n  ".implode("\n  ", array_unique($found)));
    }

    #[Test]
    public function every_inline_script_carries_the_vite_nonce_when_the_host_set_one(): void
    {
        Vite::useCspNonce('t3st');
        $found = [];
        $seen = 0;

        foreach (self::rendered(withStack: true) as $name => $html) {
            preg_match_all('/<script\b([^>]*)>/i', $html, $m);
            foreach ($m[1] as $attributes) {
                $seen++;
                // A script with a src is the include's own file: it carries
                // the nonce too, and is checked by the same rule.
                if (! preg_match('/\snonce="[^"]+"/', $attributes)) {
                    $found[] = "{$name}: <script{$attributes}>";
                }
            }
        }

        // Proof the specimens reach the scripts at all: the theme script, the
        // include, a remembered bar, the stat tile's count-up.
        $this->assertGreaterThanOrEqual(4, $seen, "only {$seen} script elements were rendered");
        $this->assertSame([], array_values(array_unique($found)), "An inline script without the page's nonce:\n  ".implode("\n  ", array_unique($found)));
    }

    #[Test]
    public function the_reader_finds_the_handlers_batch_30d_removed(): void
    {
        $this->assertSame(['onclick'], self::handlers('<button type="button" onclick="this.closest(\'[role]\').remove()">'));
        $this->assertSame(['oninput'], self::handlers('<input oninput="x()" />'));
        $this->assertSame(['onclick'], self::handlers("<button\n    onclick=\"a()\"\n>"));
        $this->assertSame([], self::handlers('<button data-ds-emit="reset" x-on:click="go()" @click="go()" wire:click="go">'));
        $this->assertSame([], self::handlers('<p>Read the onclick="x" docs</p>'));
    }

    /** @return list<string> the names of the inline handlers on the elements in $html */
    private static function handlers(string $html): array
    {
        $out = [];
        preg_match_all('/<[a-zA-Z][\w-]*\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/', $html, $tags);

        foreach ($tags[1] as $attributes) {
            preg_match_all('/(?:^|\s)(on[a-z]+)\s*=/i', $attributes, $m);
            array_push($out, ...array_map('strtolower', $m[1]));
        }

        return $out;
    }

    /** @return array<string, string> every specimen and every block state, rendered */
    private static function rendered(bool $withStack = false): array
    {
        $out = [];

        foreach (Specimens::all() as $name => $blade) {
            $out[$name] = Blade::render($blade.($withStack ? "@stack('scripts')" : ''), ['errors' => new ViewErrorBag()]);
        }

        foreach (BlocksTest::states() as $key => [$slug, $state]) {
            $out["blocks/{$key}"] = Blocks::render($slug, $state).($withStack ? Blade::render("@stack('scripts')") : '');
        }

        return $out;
    }
}
