<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** Batch 30B: the checkbox's slots and server-drawn mixed state, and ds::checkbox-group. */
final class CheckboxGroupTest extends TestCase
{
    #[Test]
    public function a_label_and_help_can_be_slots_that_hold_a_link(): void
    {
        $html = Blade::render('<x-ds::checkbox name="terms" id="t"><x-slot:label>I agree to the <a href="/terms">terms</a></x-slot:label><x-slot:help>Read <a href="/t">them</a>.</x-slot:help></x-ds::checkbox>');

        $this->assertStringContainsString('>I agree to the <a href="/terms">terms</a></label>', $html);
        $this->assertStringContainsString('<p id="t-help" class="mt-0.5 text-meta text-fg-muted">Read <a href="/t">them</a>.</p>', $html);
    }

    #[Test]
    public function the_box_sits_in_a_cell_one_label_line_tall(): void
    {
        $html = Blade::render('<x-ds::checkbox name="a" label="A" help="Long help" />');
        $this->assertStringContainsString('place-items-center h-[1lh] text-body', $html);
        $this->assertStringNotContainsString('pt-0.5', $html);

        $hidden = Blade::render('<x-ds::checkbox name="a" label="A" :hideLabel="true" />');
        $this->assertStringNotContainsString('h-[1lh]', $hidden);
    }

    #[Test]
    public function indeterminate_is_the_core_directive_not_an_x_init(): void
    {
        $html = Blade::render('<x-ds::checkbox name="a" label="A" :indeterminate="true" />');
        $this->assertStringContainsString('x-ds-indeterminate', $html);
        $this->assertStringNotContainsString('x-init', $html);
        $this->assertStringNotContainsString('x-ds-indeterminate', Blade::render('<x-ds::checkbox name="a" label="A" />'));
    }

    #[Test]
    public function a_group_is_a_fieldset_with_a_legend_whose_help_or_error_describes_it(): void
    {
        $help = Blade::render('<x-ds::checkbox-group id="g" label="It can" help="Pick some."><x-ds::checkbox name="s[]" value="a" label="A" /></x-ds::checkbox-group>');
        $this->assertMatchesRegularExpression('/<fieldset\s+class="min-w-0" id="g"\s+aria-describedby="g-help"/', $help);
        $this->assertStringContainsString('<legend class="block text-body font-medium text-fg">It can</legend>', $help);
        $this->assertStringNotContainsString('x-ds-check-all', $help);
        $this->assertStringNotContainsString('data-ds-check-item', $help);

        $error = Blade::render('<x-ds::checkbox-group id="g" label="It can" help="Pick some." error="Choose one."><x-ds::checkbox name="s[]" value="a" label="A" /></x-ds::checkbox-group>');
        $this->assertStringContainsString('aria-describedby="g-error"', $error);
        $this->assertStringContainsString('<p id="g-error"', $error);
        $this->assertStringNotContainsString('Pick some.', $error);
    }

    #[Test]
    public function all_draws_a_hidden_nameless_box_and_marks_the_boxes_it_sets(): void
    {
        $html = Blade::render('<x-ds::checkbox-group label="It can" all="Everything"><x-ds::checkbox name="s[]" value="a" label="A" /><x-ds::checkbox name="s[]" value="b" label="B" /></x-ds::checkbox-group>');

        $this->assertStringContainsString('x-data x-ds-check-all', $html);
        $this->assertStringContainsString('<div hidden data-ds-check-all-hidden', $html);
        $this->assertSame(2, substr_count($html, 'data-ds-check-item=""'));
        $this->assertSame(1, substr_count($html, 'data-ds-check-all=""'));
        $this->assertSame(2, substr_count($html, 'name="s[]"'), 'the all box posts nothing');
    }

    #[Test]
    public function a_date_picker_takes_hide_label_or_an_aria_label_and_is_no_longer_full_width(): void
    {
        $hidden = Blade::render('<x-ds::date-picker name="d" id="d" label="Updated" :hideLabel="true" />');
        $this->assertStringContainsString('<label id="d-label" for="d" class="sr-only">Updated</label>', $hidden);
        $this->assertStringContainsString('aria-labelledby="d-label d"', $hidden);
        $this->assertStringContainsString('class="relative block"', $hidden);

        $aria = Blade::render('<x-ds::date-picker name="d" id="d" aria-label="Updated" />');
        $this->assertStringContainsString('class="sr-only">Updated</label>', $aria);
        $this->assertStringContainsString('aria-labelledby="d-label d"', $aria);
    }
}
