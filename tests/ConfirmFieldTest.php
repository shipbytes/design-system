<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** Batch 30B: confirmField, the no-script contract of confirm-button and confirm-popover. */
final class ConfirmFieldTest extends TestCase
{
    #[Test]
    public function without_it_the_trigger_is_a_plain_button_as_before(): void
    {
        $html = Blade::render('<x-ds::confirm-button label="Delete" />');
        $this->assertMatchesRegularExpression('/<button\s[^>]*type="button"[^>]*data-ds-confirm-trigger/s', $html);
        $this->assertStringNotContainsString('name="confirmed"', $html);
    }

    #[Test]
    public function with_it_the_trigger_submits_without_the_field_until_the_script_runs_and_the_control_posts_it(): void
    {
        $html = Blade::render('<x-ds::confirm-button label="Delete" confirmField="confirmed" />');
        preg_match('/<button\s[^>]*data-ds-confirm-trigger[^>]*>/s', $html, $trigger);
        $this->assertStringContainsString('type="submit"', $trigger[0]);
        $this->assertStringContainsString('x-bind:type="&#039;button&#039;"', $trigger[0]);
        $this->assertStringNotContainsString('name=', $trigger[0]);
        preg_match('/<button\s[^>]*data-ds-confirm-confirm[^>]*>/s', $html, $control);
        $this->assertStringContainsString('name="confirmed"', $control[0]);
        $this->assertStringContainsString('value="1"', $control[0]);
    }

    #[Test]
    public function a_button_type_one_keeps_a_plain_trigger(): void
    {
        $html = Blade::render('<x-ds::confirm-button label="Delete" type="button" confirmField="confirmed" />');
        preg_match('/<button\s[^>]*data-ds-confirm-trigger[^>]*>/s', $html, $trigger);
        $this->assertStringContainsString('type="button"', $trigger[0]);
    }

    #[Test]
    public function the_popover_control_posts_the_field(): void
    {
        $html = Blade::render('<x-ds::confirm-popover confirmField="confirmed"><x-slot:trigger><x-ds::button>Delete</x-ds::button></x-slot:trigger></x-ds::confirm-popover>');
        preg_match('/<button\s[^>]*data-ds-confirm-confirm[^>]*>/s', $html, $control);
        $this->assertStringContainsString('name="confirmed"', $control[0]);
    }
}
