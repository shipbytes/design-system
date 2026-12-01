<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;

/**
 * Every state of every block as it rendered before batch 30D, the second
 * half of the batch's proof (SpecimensUnchanged30DTest is the first): the
 * blocks put nearly every component's fixed words on a page together, with
 * real errors, old input and sessions, so a translated string that came out
 * different anywhere shows here.
 *
 * DS_RECORD=1 vendor/bin/phpunit --filter BlocksUnchangedTest rewrites the
 * fixture, for a DELIBERATE change only, listed in the PR.
 */
final class BlocksUnchangedTest extends TestCase
{
    private const FIXTURE = __DIR__.'/Fixtures/blocks-before-30d.html.gz';

    public static function normalise(string $html): string
    {
        $html = preg_replace('/name="_token" value="[^"]*"/', 'name="_token" value="TOKEN"', $html);
        $html = preg_replace('/ds-theme-[a-z0-9]{8}/', 'ds-theme-ID', $html);
        $html = preg_replace('/ds-checklist-[0-9a-f]{8}-\d+/', 'ds-checklist-ID-N', $html);
        $html = preg_replace('/\b(ds-(?:[a-z]+-)*)[0-9a-f]{8}\b/', '$1ID', $html);

        return $html;
    }

    #[Test]
    public function every_block_state_renders_as_it_did_before_the_batch(): void
    {
        // The blocks' sample data is relative to now (sent 2 hours ago);
        // a fixed clock keeps the timestamps and the relative words still.
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 18:00:00');

        $now = [];
        foreach (BlocksTest::states() as $key => [$slug, $state]) {
            $now[$key] = self::normalise(Blocks::render($slug, $state));
        }

        if (getenv('DS_RECORD')) {
            $out = '';
            foreach ($now as $key => $html) {
                $out .= "<!-- {$key} -->\n{$html}\n";
            }
            \Illuminate\Support\Carbon::setTestNow();
            file_put_contents(self::FIXTURE, gzencode($out, 9));
            $this->markTestSkipped('fixture recorded');
        }

        \Illuminate\Support\Carbon::setTestNow();

        $before = SpecimensUnchangedTest::split(gzdecode(file_get_contents(self::FIXTURE)));
        $changed = [];
        foreach ($before as $key => $html) {
            if (! isset($now[$key]) || $html !== $now[$key]."\n") {
                $changed[] = $key;
            }
        }

        $this->assertSame([], $changed, 'These block states render differently from before batch 30D: '.implode(', ', $changed));
    }
}
