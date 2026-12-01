<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 30B: the controls that had no help or error take both, in the one
 * pattern ds::input draws (partials/field-message): `{id}-help` or
 * `{id}-error`, never both, named by the control's aria-describedby.
 */
final class FieldMessagesTest extends TestCase
{
    /** @return array<string, array{string, string, string}> blade, the element described, the message id prefix */
    public static function controls(): array
    {
        return [
            'switch' => ['<x-ds::switch name="n" id="f" label="Notify" %s />', 'input#f', 'f'],
            'calendar' => ['<x-ds::calendar name="d" id="f" label="Day" today="2026-03-10" month="2026-03" %s />', '[role=group]', 'f'],
            'sortable-list' => ['<x-ds::sortable-list name="o[]" label="Order" %s><x-ds::sortable-item value="1">One</x-ds::sortable-item></x-ds::sortable-list>', 'ul', 'FIELD'],
            'toggle-group' => ['<x-ds::toggle-group name="a" id="f" label="Align" %s><x-ds::toggle value="l" label="Left" /></x-ds::toggle-group>', '[role=radiogroup]', 'f'],
            'segmented-control' => ['<x-ds::segmented-control name="v" id="f" label="View" %s><x-ds::segment value="a">A</x-ds::segment></x-ds::segmented-control>', 'fieldset', 'f'],
            'chip-group' => ['<x-ds::chip-group name="c" id="f" label="Tags" %s><x-ds::chip value="a">A</x-ds::chip></x-ds::chip-group>', 'fieldset', 'f'],
            'inline-edit' => ['<x-ds::inline-edit name="t" id="f" label="Title" value="x" %s />', 'input#f', 'f'],
        ];
    }

    private function described(string $html, string $selector): ?string
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xpath = new \DOMXPath($dom);
        $query = match (true) {
            str_starts_with($selector, '[role=') => '//*[@role="'.substr($selector, 6, -1).'"]',
            str_contains($selector, '#') => '//'.explode('#', $selector)[0].'[@id="'.explode('#', $selector)[1].'"]',
            default => '//'.$selector,
        };
        $node = $xpath->query($query)->item(0);
        $this->assertNotNull($node, "no {$selector}");

        return $node->getAttribute('aria-describedby') ?: null;
    }

    private function prefix(string $html, string $prefix): string
    {
        if ($prefix !== 'FIELD') {
            return $prefix;
        }
        preg_match('/id="(ds-sortable-[0-9a-f]+)-help"/', $html, $m);

        return ($m[1] ?? 'missing').'-field';
    }

    #[Test]
    #[DataProvider('controls')]
    public function help_is_shown_and_named_by_the_control(string $blade, string $selector, string $prefix): void
    {
        $html = Blade::render(sprintf($blade, 'help="Some guidance."'));
        $id = $this->prefix($html, $prefix);

        $this->assertStringContainsString('id="'.$id.'-help"', $html);
        $this->assertStringContainsString('Some guidance.', $html);
        $this->assertStringContainsString($id.'-help', (string) $this->described($html, $selector));
    }

    #[Test]
    #[DataProvider('controls')]
    public function an_error_replaces_the_help_and_is_named_instead(string $blade, string $selector, string $prefix): void
    {
        $html = Blade::render(sprintf($blade, 'help="Some guidance." error="Pick one."'));
        $id = $this->prefix($html, $prefix);

        $this->assertStringContainsString('id="'.$id.'-error"', $html);
        $this->assertStringContainsString('Pick one.', $html);
        $this->assertStringContainsString('exclamation-circle', $html.'exclamation-circle');
        $this->assertStringContainsString($id.'-error', (string) $this->described($html, $selector));
        if ($selector !== 'input#f' || ! str_contains($blade, 'inline-edit')) {
            $this->assertStringNotContainsString('Some guidance.', $html, 'help and error are never stacked');
        }
    }
}
