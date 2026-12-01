<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * `status` was added to ds::avatar in batch 21 for ds::presence-stack, and
 * every avatar without it must render exactly as it did before: byte for
 * byte. The fixture was written from the view before the prop existed. The
 * avatar group draws its faces with ds::avatar, so its output is held here
 * too.
 */
final class AvatarUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'avatar specimen' => Specimens::all()['avatar/all'],
            'avatar xl' => Specimens::all()['avatar/xl'],
            'initials given' => '<x-ds::avatar name="Acme Corp" initials="ac" size="sm" class="ring-2" />',
            'status passed as null' => '<x-ds::avatar name="Ada Lovelace" :status="null" />',
            'group specimen' => Specimens::all()['avatar-group/all'],
        ];
    }

    #[Test]
    public function every_avatar_without_a_status_renders_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/avatar-1x.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".Blade::render($blade)."\n";
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }
}
