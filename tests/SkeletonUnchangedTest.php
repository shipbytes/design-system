<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * `shimmer` was added to ds::skeleton in batch 20, and every skeleton that
 * does not ask for it must render exactly as it did before: byte for byte,
 * whitespace included. The fixture was written from the view before the prop
 * existed; `:shimmer="false"` is in it because a false attribute rendered
 * nothing then and must render nothing now.
 */
final class SkeletonUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'specimen' => Specimens::all()['skeleton/all'],
            'with attributes' => '<x-ds::skeleton variant="text" :lines="4" class="max-w-md" />',
            'shimmer passed as false' => '<x-ds::skeleton variant="block" size="lg" :shimmer="false" />',
        ];
    }

    #[Test]
    public function every_skeleton_without_shimmer_renders_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/skeleton-1x.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".Blade::render($blade)."\n";
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }
}
