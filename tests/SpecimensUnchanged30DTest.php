<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 30D's proof, the same shape as SpecimensUnchangedTest: EVERY
 * specimen that existed when the batch began, rendered from the views before
 * its first change, in one gzipped fixture with its keys in it. The batch put
 * every fixed English word through Laravel's translator and swept the views
 * for accessibility; this is what shows the English a page renders stayed
 * byte for byte the same, and that each deliberate change is one.
 *
 * A deliberate change of output edits the fixture in the same commit
 * (`php tests/Fixtures/record-specimens.php` rewrites it for the keys it
 * names) and is listed in the PR under "Output changes".
 */
final class SpecimensUnchanged30DTest extends TestCase
{
    public const FIXTURE = __DIR__.'/Fixtures/specimens-before-30d.html.gz';

    #[Test]
    public function every_specimen_from_before_the_batch_renders_as_it_did(): void
    {
        $before = SpecimensUnchangedTest::split(gzdecode(file_get_contents(self::FIXTURE)));
        $all = Specimens::all();

        $this->assertGreaterThan(170, count($before));

        $clock = fn (string $html) => preg_replace('/>\s*(?:about )?\d+ (?:second|minute|hour|day|week|month|year)s? (?:ago|from now)\s*</', '>RELATIVE<', $html);

        $changed = [];
        foreach ($before as $key => $html) {
            $this->assertArrayHasKey($key, $all, "the specimen {$key} is gone");
            if ($clock($html) !== $clock(SpecimensUnchangedTest::render($all[$key])."\n")) {
                $changed[] = $key;
            }
        }

        $this->assertSame([], $changed, 'These render differently from before batch 30D: '.implode(', ', $changed));
    }
}
