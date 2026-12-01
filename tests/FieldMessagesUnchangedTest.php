<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 30B gave switch, toggle-group, segmented-control, chip-group,
 * calendar, sortable-list and inline-edit `help` and `error` (and a visible
 * label where they had none), in the field pattern ds::input uses. A
 * control given none of them must render exactly as before: the fixture was
 * written from the views before the change. Random ids are normalised.
 *
 * segmented-control and chip-group draw a VISIBLE label in the field
 * label's style since that batch (a deliberate change), so they are held
 * here with `hideLabel`, the case the change does not touch.
 */
final class FieldMessagesUnchangedTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'switch' => Specimens::all()['switch/all'],
            'toggle-group, single' => '<x-ds::toggle-group label="Alignment" name="align"><x-ds::toggle value="left" label="Left" icon="bars-3-bottom-left" :pressed="true" /><x-ds::toggle value="right" label="Right" icon="bars-3-bottom-right" /></x-ds::toggle-group>',
            'toggle-group, multiple, bound' => '<x-ds::toggle-group label="Marks" type="multiple" name="marks" id="marks" wire:model="marks" class="mt-2"><x-ds::toggle value="bold" label="Bold" /></x-ds::toggle-group>',
            'segmented, hidden label' => '<x-ds::segmented-control name="view" label="View" :hideLabel="true"><x-ds::segment value="list" :checked="true">List</x-ds::segment><x-ds::segment value="board">Board</x-ds::segment></x-ds::segmented-control>',
            'chips, hidden label' => '<x-ds::chip-group name="tags" label="Tags" :hideLabel="true" :multiple="true"><x-ds::chip value="a" :checked="true">A</x-ds::chip><x-ds::chip value="b">B</x-ds::chip></x-ds::chip-group>',
            'calendar' => '<x-ds::calendar name="day" label="Day" value="2026-03-04" today="2026-03-10" month="2026-03" />',
            'calendar, no label' => '<x-ds::calendar aria-label="Pick a day" today="2026-03-10" month="2026-03" />',
            'sortable' => '<x-ds::sortable-list label="Order" name="order[]"><x-ds::sortable-item value="1">One</x-ds::sortable-item><x-ds::sortable-item value="2">Two</x-ds::sortable-item></x-ds::sortable-list>',
            'inline edit' => '<x-ds::inline-edit name="title" label="Title" value="Q3 roadmap" />',
            'inline edit, error' => '<x-ds::inline-edit name="title" label="Title" value="" placeholder="Untitled" error="Give it a title." id="t2" />',
        ];
    }

    public static function render(string $blade): string
    {
        return preg_replace('/ds-[0-9a-f]{8}/', 'ds-ID', Blade::render($blade));
    }

    public static function rendered(): string
    {
        $rendered = '';
        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".self::render($blade)."\n";
        }

        return $rendered;
    }

    #[Test]
    public function every_control_without_help_error_or_a_shown_label_renders_exactly_as_before(): void
    {
        $this->assertSame(file_get_contents(__DIR__.'/Fixtures/field-messages-before.html'), self::rendered());
    }
}
