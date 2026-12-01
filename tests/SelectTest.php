<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * Where ds::select puts the attributes a host passes (batch 30B): the
 * binding on the root beside x-modelable, the name-giving and described-by
 * attributes on the trigger, `form` and `required` on what posts.
 */
final class SelectTest extends TestCase
{
    private function dom(string $html): \DOMXPath
    {
        $doc = new \DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_NOERROR);

        return new \DOMXPath($doc);
    }

    #[Test]
    public function wire_model_goes_on_the_root_beside_x_modelable_and_the_state_is_ds_prefixed(): void
    {
        $x = $this->dom(Blade::render('<x-ds::select name="plan" label="Plan" wire:model.live="plan" :options="[\'free\' => \'Free\', \'pro\' => \'Pro\']" value="pro" />'));
        $root = $x->query('//div[@x-modelable]')->item(0);

        $this->assertSame('dsValue', $root->getAttribute('x-modelable'));
        $this->assertSame('plan', $root->getAttribute('wire:model.live'));
        $this->assertSame('{"dsOpen":false,"dsValue":"pro","dsLabel":"Pro"}', $root->getAttribute('x-data'));
        $this->assertStringContainsString('{"free":"Free","pro":"Pro"}', $root->getAttribute('x-init'));
        // Nothing inside still speaks of the unprefixed names.
        $this->assertSame('dsValue', $x->query('//input[@type="hidden"]')->item(0)->getAttribute(':value'));
        $this->assertSame(1, substr_count($x->document->saveHTML(), 'wire:model.live='));
    }

    #[Test]
    public function aria_attributes_and_autofocus_go_on_the_trigger_and_name_the_list_too(): void
    {
        $x = $this->dom(Blade::render('<x-ds::select name="per_page" aria-label="Rows per page" aria-describedby="hint" autofocus data-test="row" :options="[10 => \'10\']" help="Applies to this table." />'));
        $trigger = $x->query('//button[@data-ds-select-trigger]')->item(0);

        $this->assertSame('Rows per page', $trigger->getAttribute('aria-label'));
        $this->assertTrue($trigger->hasAttribute('autofocus'));
        $this->assertMatchesRegularExpression('/^ds-[0-9a-f]{8}-help hint$/', $trigger->getAttribute('aria-describedby'));
        $this->assertSame('Rows per page', $x->query('//ul[@role="listbox"]')->item(0)->getAttribute('aria-label'));
        $this->assertSame('row', $x->query('//div[@x-data]')->item(0)->getAttribute('data-test'));
    }

    #[Test]
    public function hide_label_keeps_the_label_as_the_name_and_drops_the_gap(): void
    {
        $x = $this->dom(Blade::render('<x-ds::select name="tz" label="Time zone" :hideLabel="true" :options="[\'utc\' => \'UTC\']" />'));

        $this->assertSame('sr-only', $x->query('//label')->item(0)->getAttribute('class'));
        $this->assertStringNotContainsString('mt-1.5', $x->query('//button')->item(0)->getAttribute('class'));
        $this->assertStringContainsString('-label', $x->query('//button')->item(0)->getAttribute('aria-labelledby'));
    }

    #[Test]
    public function form_goes_on_what_posts_and_required_adds_an_unnamed_field_the_browser_validates(): void
    {
        $x = $this->dom(Blade::render('<x-ds::select name="plan" label="Plan" form="checkout" required :options="[\'free\' => \'Free\']" />'));

        $hidden = $x->query('//input[@type="hidden"]')->item(0);
        $this->assertSame('checkout', $hidden->getAttribute('form'));
        $this->assertFalse($hidden->hasAttribute('required'));

        $check = $x->query('//input[@required]')->item(0);
        $this->assertSame('text', $check->getAttribute('type'));
        $this->assertFalse($check->hasAttribute('name'));
        $this->assertSame('checkout', $check->getAttribute('form'));
        $this->assertSame('', $check->getAttribute('value'));
        $this->assertSame('true', $x->query('//button')->item(0)->getAttribute('aria-required'));
        $this->assertFalse($x->query('//div[@x-data]')->item(0)->hasAttribute('required'));
    }
}
