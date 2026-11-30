<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Shipbytes\BladeUi\Support\AgentState;

/**
 * Batch 23's server-side contracts: the shared status set, and what
 * reasoning, agent-status, tool-call, agent-plan and agent-timeline render
 * before any script. Their behaviour (keep-toggle over a morph, the
 * column-reverse follow, the fold) is driven in scripts/test-behaviour.mjs.
 */
final class AgentComponentsTest extends TestCase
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
    public function the_status_set_takes_the_frameworks_spellings_and_draws_anything_else_as_pending(): void
    {
        $this->assertSame(AgentState::STATUSES, ['pending', 'running', 'done', 'failed', 'cancelled', 'waiting']);

        foreach ([
            'in_progress' => 'running', 'IN-PROGRESS' => 'running', 'completed' => 'done', 'succeeded' => 'done',
            'error' => 'failed', 'canceled' => 'cancelled', 'requires_action' => 'waiting', 'queued' => 'pending',
            'nonsense' => 'pending', null => 'pending', 'done' => 'done',
        ] as $given => $expected) {
            $this->assertSame($expected, AgentState::normalise($given), "normalise({$given})");
        }

        $this->assertTrue(AgentState::live('waiting'));
        $this->assertFalse(AgentState::live('done'));
        $this->assertSame('Waiting for you', AgentState::word('waiting'));
        $this->assertSame('Fertig', AgentState::word('done', ['done' => 'Fertig']));
        $this->assertSame('Failed', AgentState::word('failed', ['done' => 'Fertig']));
    }

    #[Test]
    public function durations_are_words_short_forms_and_iso(): void
    {
        $this->assertSame('12 seconds', AgentState::duration(12));
        $this->assertSame('1 second', AgentState::duration(1));
        $this->assertSame('1 minute 4 seconds', AgentState::duration(64));
        $this->assertSame('1m 4s', AgentState::duration(64, true));
        $this->assertSame('0.4s', AgentState::duration(0.4, true));
        $this->assertSame('1.2s', AgentState::duration(1.24, true));
        $this->assertSame('2h 5m', AgentState::duration(7500, true));
        $this->assertNull(AgentState::duration('soon'));
        $this->assertNull(AgentState::duration(null));
        $this->assertSame('PT1M4S', AgentState::isoDuration(64));
        $this->assertSame('Used 1 tool', AgentState::count('Used :count tool|Used :count tools', 1));
        $this->assertSame('Used 3 tools', AgentState::count('Used :count tool|Used :count tools', 3));
    }

    #[Test]
    public function reasoning_is_open_while_running_closed_once_done_and_announces_only_the_change(): void
    {
        $running = Blade::render('<x-ds::reasoning status="running">Text</x-ds::reasoning>');
        $done = Blade::render('<x-ds::reasoning :duration="12">Text</x-ds::reasoning>');
        $kept = Blade::render('<x-ds::reasoning :duration="12" :collapseWhenDone="false">Text</x-ds::reasoning>');

        $this->assertCount(1, $this->nodes($running, '//details[@open]'));
        $this->assertCount(0, $this->nodes($done, '//details[@open]'));
        $this->assertCount(1, $this->nodes($kept, '//details[@open]'));

        $this->assertSame('', $this->text($this->nodes($running, '//div[@data-ds-reasoning]/*[@role="status"]')[0]));
        $this->assertSame('Thought for 12 seconds', $this->text($this->nodes($done, '//div[@data-ds-reasoning]/*[@role="status"]')[0]));
        $this->assertCount(0, $this->nodes($running, '//details//*[@aria-live]'), 'the body is never a live region');
        $this->assertStringContainsString('x-ds-keep-toggle', $running);
    }

    #[Test]
    public function agent_status_keeps_the_clock_and_stop_outside_its_live_region(): void
    {
        $html = Blade::render('<x-ds::agent-status label="Searching" :elapsed="64" :steps="[3, 7]" cancelHref="/stop" />');
        $region = $this->nodes($html, '//*[@role="status"]')[0];

        $this->assertSame('polite', $region->getAttribute('aria-live'));
        $this->assertSame('true', $region->getAttribute('aria-atomic'));
        $this->assertStringContainsString('3 of 7', $this->text($region));
        $this->assertCount(0, $this->nodes($html, '//*[@role="status"]//time | //*[@role="status"]//a'));
        $this->assertSame('PT1M4S', $this->nodes($html, '//time')[0]->getAttribute('datetime'));
        $this->assertCount(1, $this->nodes($html, '//a[@href="/stop"]'));

        $done = Blade::render('<x-ds::agent-status status="done" label="Answered" cancelHref="/stop" />');
        $this->assertCount(0, $this->nodes($done, '//a[@href="/stop"]'), 'Stop only while live');
    }

    #[Test]
    public function a_tool_call_draws_json_with_the_viewer_text_with_the_code_block_and_opens_when_waiting(): void
    {
        $html = Blade::render(
            '<x-ds::tool-call id="c1" name="search" :arguments="$args" result="plain text" :copy="false" />',
            ['args' => '{"q":"refunds"}'],
        );
        $this->assertCount(1, $this->nodes($html, '//*[@id="c1-arguments"]'));
        $this->assertStringContainsString('data-ds-json', $html);
        $this->assertStringContainsString('plain text', $html);

        $waiting = Blade::render('<x-ds::tool-call name="send" status="waiting" :copy="false" />');
        $card = $this->nodes($waiting, '//details[@data-ds-tool-call]')[0];
        $this->assertTrue($card->hasAttribute('open'));
        $this->assertTrue($card->hasAttribute('data-ds-open-required'));
        $this->assertStringContainsString('Waiting for your approval', $waiting);
    }

    #[Test]
    public function a_group_counts_its_calls_and_shows_the_state_that_matters_most(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ds::tool-call-group>
                <x-ds::tool-call name="a" />
                <x-ds::tool-call name="b" status="failed" />
                <x-ds::tool-call name="c" status="waiting" :copy="false" />
            </x-ds::tool-call-group>
            BLADE);
        $group = $this->nodes($html, '//details')[0];

        $this->assertStringContainsString('Used 3 tools', $this->text($group->getElementsByTagName('summary')[0]));
        $this->assertSame('waiting', $this->nodes($html, '//summary//*[@data-ds-agent-mark]')[0]->getAttribute('data-ds-agent-mark'));
        $this->assertTrue($group->hasAttribute('open'));
    }

    #[Test]
    public function a_plan_counts_its_own_steps_and_marks_the_current_one_in_html(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ds::agent-plan title="Plan">
                <x-ds::agent-plan-step label="One" status="done" />
                <x-ds::agent-plan-step label="Two" status="failed">
                    <x-ds::agent-plan-step label="Sub" status="done" />
                </x-ds::agent-plan-step>
                <x-ds::agent-plan-step label="Three" />
            </x-ds::agent-plan>
            BLADE);

        $this->assertStringContainsString('1 of 3 done', $html, 'substeps are not counted');
        $current = $this->nodes($html, '//li[@data-ds-current]');
        $this->assertCount(1, $current);
        $this->assertStringContainsString('Two', $this->text($current[0]), 'no step running: the first failure');

        $rows = Blade::render('<x-ds::agent-plan title="P" :steps="$steps" />', ['steps' => [
            ['label' => 'A', 'status' => 'done'], ['label' => 'B', 'status' => 'running'],
        ]]);
        $this->assertSame('In progress: B', $this->text($this->nodes($rows, '//li[@aria-current="step"]//p')[0]));
    }

    #[Test]
    public function the_timeline_marks_all_but_the_last_rows_folded_and_counts_them(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ds::agent-timeline label="Run" :fold="2">
                <x-ds::agent-timeline-item title="A" />
                <x-ds::agent-timeline-item title="B" />
                <x-ds::agent-timeline-item title="C" />
                <x-ds::agent-timeline-item title="D" status="running" />
            </x-ds::agent-timeline>
            BLADE);

        $this->assertCount(4, $this->nodes($html, '//li[@data-ds-agent-item]'));
        $this->assertCount(2, $this->nodes($html, '//li[@data-ds-agent-item][@data-ds-folded]'));
        $this->assertStringContainsString('Show 2 earlier steps', $html);
        $last = $this->nodes($html, '//li[@data-ds-agent-item]')[3];
        $this->assertFalse($last->hasAttribute('data-ds-folded'));
        $this->assertSame('running', $last->getAttribute('data-ds-agent-status'));

        $short = Blade::render('<x-ds::agent-timeline label="Run" :fold="5"><x-ds::agent-timeline-item title="A" /></x-ds::agent-timeline>');
        $this->assertStringNotContainsString('data-ds-agent-fold', $short, 'nothing to fold, no fold row');
    }
}
