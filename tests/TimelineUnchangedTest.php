<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 23 gave ds::timeline-item three options for ds::agent-timeline to
 * build on: `rail` (dashed), the `marker` slot and `collapsible` with
 * `open`. Every item that asks for none of them must render exactly as it
 * did before, byte for byte, whitespace included.
 *
 * The fixture was written from the view before those existed. The cases are
 * the timeline specimen without its one relative time (which reads the
 * clock), the dense and grouped forms, an icon, an avatar, a link, actions,
 * and `collapsible` and `open` passed as false, which must change nothing.
 * (`rail` is not in that case: before it was a prop it landed on the item
 * as an attribute.)
 */
final class TimelineUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'items' => <<<'BLADE'
                <x-ds::timeline label="Order history">
                    <x-ds::timeline-item title="Shipped" time="2026-11-12T10:42:00Z" icon="truck" tone="success">Two parcels.</x-ds::timeline-item>
                    <x-ds::timeline-item title="Payment failed" :time="new DateTimeImmutable('2026-11-10 09:31')" icon="exclamation-triangle" tone="danger">
                        Declined.
                        <x-slot:actions><x-ds::button size="sm" variant="secondary">Retry</x-ds::button></x-slot:actions>
                    </x-ds::timeline-item>
                    <x-ds::timeline-item title="Ada added a note" avatar="Ada Lovelace" time="Yesterday" datetime="2026-11-11" href="/notes/1" />
                    <x-ds::timeline-item title="Grace replied" :avatar="['name' => 'Grace Hopper', 'src' => '/grace.jpg']" time="2026-11-09" />
                    <x-ds::timeline-item title="Placed" time="2026-11-09T08:00:00+05:30" time-format="j M, H:i" tone="accent" />
                    <x-ds::timeline-item tone="nonsense" time="">A body with no title.</x-ds::timeline-item>
                </x-ds::timeline>
                BLADE,
            'dense and grouped' => <<<'BLADE'
                <x-ds::timeline :dense="true">
                    <x-ds::timeline-group label="Today">
                        <x-ds::timeline-item title="Deployed" time="10:42" tone="warning" />
                    </x-ds::timeline-group>
                    <x-ds::timeline-group label="Yesterday" :level="9">
                        <x-ds::timeline-item title="Built" />
                    </x-ds::timeline-group>
                </x-ds::timeline>
                BLADE,
            'attributes' => '<x-ds::timeline-item id="t1" class="mt-2" wire:key="t1" title="Kept" icon="sparkles" tone="accent" />',
            'new props at their defaults' => '<x-ds::timeline-item title="Same" :collapsible="false" :open="false">Body</x-ds::timeline-item>',
        ];
    }

    #[Test]
    public function every_item_without_the_new_options_renders_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/timeline-before-agent.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".Blade::render($blade)."\n";
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }
}
