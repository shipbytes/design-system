<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Shipbytes\BladeUi\Support\ProviderState;
use Shipbytes\BladeUi\Support\Url;

/**
 * Batch 24's server-side contracts: what starter-prompts, sources,
 * response-feedback, agent-handoff, generation-stats, api-key-field and
 * provider-status render before any script, and the security rules the API
 * key field enforces. Their behaviour (prompt fill, feedback toggles, the
 * citation's card, Enter in the key field) is driven in
 * scripts/test-behaviour.mjs.
 */
final class ChatComponentsTest extends TestCase
{
    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<!doctype html><meta charset="utf-8">'.$html);
        libxml_clear_errors();

        return new \DOMXPath($document);
    }

    private function nodes(string $html, string $query): array
    {
        return iterator_to_array($this->xpath($html)->query($query));
    }

    private function text(\DOMNode $node): string
    {
        return trim(preg_replace('/\s+/u', ' ', $node->textContent));
    }

    #[Test]
    public function only_http_with_a_host_is_a_link_and_pictures_may_also_be_paths_or_data(): void
    {
        $this->assertSame('example.com', Url::read('https://www.example.com/a')['domain']);
        $this->assertTrue(Url::read("  https://example.com/\n")['safe']);
        foreach (['javascript:alert(1)', "java\tscript:alert(1)", 'data:text/html,x', 'ftp://example.com', 'https://', '//example.com', ''] as $bad) {
            $this->assertFalse(Url::read($bad)['safe'], $bad);
        }

        $this->assertSame('/favicons/a.png', Url::picture('/favicons/a.png'));
        $this->assertSame('data:image/png;base64,AA', Url::picture('data:image/png;base64,AA'));
        $this->assertNull(Url::picture('javascript:alert(1)'));
        $this->assertNull(Url::picture('data:text/html,x'));
    }

    #[Test]
    public function starter_prompts_post_or_link_with_no_script(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ds::starter-prompts name="q" :prompts="['Summarise', ['label' => 'Draft', 'prompt' => 'Draft a reply'], ['label' => 'Guide', 'href' => '/guide'], ['label' => '  ']]" />
            BLADE);

        $buttons = $this->nodes($html, '//button[@data-ds-prompt]');
        $this->assertCount(2, $buttons, 'a row with no words is dropped, the link is not a button');
        $this->assertSame('submit', $buttons[0]->getAttribute('type'));
        $this->assertSame('q', $buttons[0]->getAttribute('name'));
        $this->assertSame('Summarise', $buttons[0]->getAttribute('value'));
        $this->assertSame('Draft a reply', $buttons[1]->getAttribute('value'), 'the prompt, not the label, is posted');
        $this->assertCount(1, $this->nodes($html, '//a[@href="/guide"][@data-ds-prompt]'));

        $list = $this->nodes($html, '//ul[@aria-labelledby]')[0];
        $label = $this->nodes($html, '//*[@id="'.$list->getAttribute('aria-labelledby').'"]')[0];
        $this->assertSame('Suggested prompts', $this->text($label));
    }

    #[Test]
    public function a_source_card_is_one_link_only_for_a_safe_url_and_a_citation_names_its_source(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ds::sources anchor="m1" :sources="[['title' => 'Refunds', 'url' => 'https://help.example.com/r', 'snippet' => 'Thirty days.'], ['title' => 'Bad', 'url' => 'javascript:alert(1)', 'favicon' => 'javascript:alert(2)']]" />
            <x-ds::citation number="1" anchor="m1" title="Refunds" url="https://help.example.com/r" />
            BLADE);

        $this->assertDoesNotMatchRegularExpression('/(href|src)="javascript:/', $html);
        $links = $this->nodes($html, '//*[@data-ds-sources]//a[@data-ds-source-card]');
        $this->assertCount(1, $links);
        $this->assertSame('m1-1', $links[0]->getAttribute('id'));
        $this->assertSame('noopener noreferrer', $links[0]->getAttribute('rel'));
        $this->assertCount(1, $this->nodes($html, '//span[@data-ds-source-card][@id="m1-2"]'), 'an unsafe URL is text');

        $marker = $this->nodes($html, '//a[@href="#m1-1"][@aria-label]')[0];
        $this->assertSame('Source 1: Refunds', $marker->getAttribute('aria-label'));

        $max = Blade::render('<x-ds::sources :max="1" :sources="[[\'title\' => \'A\', \'url\' => \'https://a.example\'], [\'title\' => \'B\', \'url\' => \'https://b.example\']]" />');
        $this->assertCount(1, $this->nodes($max, '//details//ol[@start="2"]'), 'the rest are a second list, numbered on');
    }

    #[Test]
    public function response_feedback_is_a_form_whose_pressed_thumb_posts_empty(): void
    {
        $html = Blade::render('<x-ds::response-feedback action="/f" value="up" :reasons="[\'wrong\' => \'Not correct\']" />');

        $this->assertCount(1, $this->nodes($html, '//form[@method="post"][@action="/f"][@data-ds-feedback]'));
        $up = $this->nodes($html, '//button[@data-ds-feedback-choice="up"]')[0];
        $down = $this->nodes($html, '//button[@data-ds-feedback-choice="down"]')[0];
        $this->assertSame('true', $up->getAttribute('aria-pressed'));
        $this->assertSame('', $up->getAttribute('value'), 'a second press clears');
        $this->assertSame('false', $down->getAttribute('aria-pressed'));
        $this->assertSame('down', $down->getAttribute('value'));
        $this->assertTrue($this->nodes($html, '//details[@data-ds-feedback-more]')[0]->hasAttribute('hidden'));

        $asking = Blade::render('<x-ds::response-feedback value="down" :reasons="[\'wrong\' => \'Not correct\']" />');
        $more = $this->nodes($asking, '//details[@data-ds-feedback-more]')[0];
        $this->assertTrue($more->hasAttribute('open'));
        $this->assertFalse($more->hasAttribute('hidden'));
        $this->assertCount(1, $this->nodes($asking, '//input[@name="reason[]"][@value="wrong"]'));
        $this->assertCount(1, $this->nodes($asking, '//textarea[@name="comment"]'));
        $this->assertCount(0, $this->nodes($asking, '//form'), 'no action, no form');

        $thanked = Blade::render('<x-ds::response-feedback value="up" :submitted="true" />');
        $this->assertSame('Thanks for the feedback', $this->text($this->nodes($thanked, '//*[@role="status"][@data-ds-feedback-thanks]')[0]));
    }

    #[Test]
    public function a_handoff_is_one_sentence_with_the_avatars_hidden(): void
    {
        $html = Blade::render('<x-ds::agent-handoff from="Research agent" :to="[\'name\' => \'Maya\', \'kind\' => \'human\']" status="waiting" reason="Needs a person" />');

        $this->assertStringContainsString('Research agent handed off to Maya', $this->text($this->nodes($html, '//*[@data-ds-agent-handoff]')[0]));
        $this->assertStringContainsString('Waiting for you', $html);
        $this->assertNotEmpty($this->nodes($html, '//*[@data-ds-agent-handoff]/*[@aria-hidden="true"]'));
        $this->assertCount(0, $this->nodes($html, '//*[@role="separator"]'));
    }

    #[Test]
    public function generation_stats_name_every_number_and_flag_only_an_unusual_stop(): void
    {
        $html = Blade::render('<x-ds::generation-stats model="m" :inputTokens="1234" :outputTokens="356" :duration="2400" cost="0.0042" finishReason="end_turn" />');
        $this->assertCount(1, $this->nodes($html, '//dl[@aria-label="Generation details"]'));
        $this->assertStringContainsString('1,234', $html);
        $this->assertStringContainsString('$0.0042', $html);
        $this->assertStringContainsString('148', $html, 'tokens per second worked out');
        $this->assertStringNotContainsString('Stopped', $html);
        foreach ($this->nodes($html, '//dd') as $dd) {
            $this->assertSame('dt', $dd->previousSibling?->nodeName === '#text' ? $dd->previousSibling->previousSibling?->nodeName : $dd->previousSibling?->nodeName);
        }

        $long = Blade::render('<x-ds::generation-stats :outputTokens="10" finishReason="max_tokens" />');
        $this->assertStringContainsString('Stopped: length', $long);

        $popover = Blade::render('<x-ds::generation-stats variant="popover" :outputTokens="10" />');
        $summary = $this->nodes($popover, '//details/summary')[0];
        $this->assertStringContainsString('Generation details', $this->text($summary));
    }

    #[Test]
    public function the_key_field_refuses_a_value_and_renders_only_the_hint(): void
    {
        try {
            Blade::render('<x-ds::api-key-field value="sk-secret" />');
            $this->fail('a value was accepted');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('value', $e->getPrevious()?->getMessage() ?? $e->getMessage());
        }

        $html = Blade::render('<x-ds::api-key-field provider="OpenAI" hint="sk-…a1b2" status="valid" :test="true" action="/keys" />');
        $input = $this->nodes($html, '//input[@type="password"]')[0];
        $this->assertFalse($input->hasAttribute('value'));
        foreach (['autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'off', 'autocorrect' => 'off'] as $attribute => $value) {
            $this->assertSame($value, $input->getAttribute($attribute), $attribute);
        }
        foreach (['data-1p-ignore', 'data-lpignore', 'data-bwignore'] as $attribute) {
            $this->assertTrue($input->hasAttribute($attribute), $attribute);
        }
        $this->assertStringContainsString('sk-…a1b2', $html);

        // Enter submits with the first submit button in tree order: that has
        // to be save, never Remove.
        $first = $this->nodes($html, '(//form//button[@type="submit"])[1]')[0];
        $this->assertSame('save', $first->getAttribute('value'));
        $this->assertTrue($first->hasAttribute('hidden'));
        $this->assertCount(1, $this->nodes($html, '//button[@name="intent"][@value="test"]'));

        $panel = Blade::render('<x-ds::provider-keys action="/keys" :providers="[[\'id\' => \'openai\', \'provider\' => \'OpenAI\']]" />');
        $this->assertCount(1, $this->nodes($panel, '//input[@name="keys[openai]"]'));
        $this->assertCount(1, $this->nodes($panel, '//button[@name="intent[all]"][@value="save"]'));
    }

    #[Test]
    public function provider_status_takes_the_worst_and_speaks_only_the_overall_state(): void
    {
        $summary = ProviderState::summary(['up', 'partial_outage', 'major_outage', 'degraded']);
        $this->assertSame('down', $summary['state']);
        $this->assertSame('1 down, 2 degraded', $summary['text']);
        $this->assertSame('operational', ProviderState::summary([true])['state']);
        $this->assertSame('unknown', ProviderState::normalise('nonsense'));

        $html = Blade::render('<x-ds::provider-status variant="inline" :providers="[[\'name\' => \'A\', \'status\' => \'degraded\']]"><x-ds::provider-status-item name="B" status="down" /></x-ds::provider-status>');
        $live = $this->nodes($html, '//*[@aria-live="polite"]');
        $this->assertCount(1, $live);
        $this->assertStringNotContainsString('1', $this->text($live[0]), 'counts stay out of the live region');
        $this->assertStringContainsString('1 down, 1 degraded', $this->text($this->nodes($html, '//*[@data-ds-provider-status]')[0]));

        $list = Blade::render('<x-ds::provider-status :providers="[[\'name\' => \'A\', \'status\' => \'up\', \'uptime\' => [\'up\', \'down\', true]]]" />');
        $this->assertCount(0, $this->nodes($list, '//*[@aria-live]'), 'the list has no live region');
        $this->assertSame('Last 3 checks: 2 operational, 1 down', $this->nodes($list, '//*[@role="img"]')[0]->getAttribute('aria-label'));
    }
}
