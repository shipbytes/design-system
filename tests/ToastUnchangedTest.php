<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * `duration`, `actionLabel` and `shortcut` were added to ds::toast in batch
 * 20 (the undo toast), and every toast that does not ask for them must render
 * exactly as it did before: byte for byte, whitespace included.
 *
 * The fixture was written from the view before those props existed. The cases
 * are the specimen (every tone, a title, `dismiss`, the `action` slot), the
 * client-side list the docs show, with its bound title, and an action slot
 * with a dismiss together.
 */
final class ToastUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'specimen' => Specimens::all()['toast/all'],
            'client-side list' => <<<'BLADE'
                <template x-for="item in toasts.filter(t => t.tone === 'success')" :key="item.id">
                    <x-ds::toast tone="success" ::title="item.title"
                        dismiss="toasts = toasts.filter(t => t.id !== item.id)" />
                </template>
                BLADE,
            'action and dismiss' => <<<'BLADE'
                <x-ds::toast icon="archive-box" class="max-w-sm" dismiss="open = false">
                    Message archived.
                    <x-slot:action><x-ds::button variant="ghost" size="sm" @click="undo()">Undo</x-ds::button></x-slot:action>
                </x-ds::toast>
                BLADE,
        ];
    }

    #[Test]
    public function every_toast_without_the_undo_props_renders_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/toast-1x.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".Blade::render($blade)."\n";
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }
}
