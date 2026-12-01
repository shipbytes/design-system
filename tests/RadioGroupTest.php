<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * A radio group given both `help` and `error` showed only the error, as
 * designed, but its fieldset still pointed aria-describedby at the help it
 * had not drawn. Found by the every-input block's audit (batch 26). The fix
 * must leave every other group exactly as it was: the fixture was written
 * from the view before it, the group's random id normalised.
 */
final class RadioGroupTest extends TestCase
{
    /** @return array<string, string> */
    public static function cases(): array
    {
        return [
            'specimen' => Specimens::all()['radio/all'],
            'help only' => '<x-ds::radio-group label="Week starts on" help="For calendars."><x-ds::radio name="w" value="mon" label="Monday" /></x-ds::radio-group>',
            'error only' => '<x-ds::radio-group label="Time format" error="Choose one."><x-ds::radio name="t" value="24" label="24-hour" /></x-ds::radio-group>',
            'neither' => '<x-ds::radio-group label="Size" class="mt-2"><x-ds::radio name="s" value="m" label="Medium" /></x-ds::radio-group>',
        ];
    }

    private static function render(string $blade): string
    {
        return preg_replace('/ds-group-[0-9a-f]{8}/', 'ds-group-ID', preg_replace('/ds-[0-9a-f]{8}\b/', 'ds-ID', Blade::render($blade)));
    }

    #[Test]
    public function every_group_without_both_help_and_error_renders_exactly_as_before(): void
    {
        $rendered = '';
        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".self::render($blade)."\n";
        }

        $this->assertSame(file_get_contents(__DIR__.'/Fixtures/radio-group-1x.html'), $rendered);
    }

    #[Test]
    public function with_help_and_an_error_it_is_described_by_the_error_alone(): void
    {
        $html = self::render('<x-ds::radio-group label="Time format" help="How times are written." error="Choose one."><x-ds::radio name="t" value="24" label="24-hour" /></x-ds::radio-group>');

        $this->assertStringContainsString('aria-describedby="ds-group-ID-error"', $html);
        $this->assertStringNotContainsString('ds-group-ID-help', $html);
        $this->assertStringContainsString('Choose one.', $html);
    }
}
