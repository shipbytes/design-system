<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * A tree table before any script runs: the structure Support\TreeGrid counts
 * into the rendered rows, the one tab stop, the rows under closed ones, and
 * the trees it refuses. The keys are in test-behaviour.mjs.
 */
final class TreeGridTest extends TestCase
{
    private function rows(string $rows): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<!doctype html><meta charset="utf-8">'.Blade::render('<x-ds::table tree label="Accounts">'.$rows.'</x-ds::table>'));
        libxml_clear_errors();

        return new \DOMXPath($document);
    }

    private function row(int $level, string $name, string $more = ''): string
    {
        return '<x-ds::table-row :level="'.$level.'" '.$more.'><x-ds::table-cell>'.$name.'</x-ds::table-cell></x-ds::table-row>';
    }

    /** @return array<string, string> first cell's words => "level/setsize/posinset/expanded/tabindex/hidden" */
    private function places(\DOMXPath $x): array
    {
        $out = [];
        foreach ($x->query('//tr[@data-ds-treegrid-row]') as $row) {
            $name = trim((string) $x->query('.//td//div[contains(@class, "flex-1")]', $row)->item(0)?->textContent);
            $out[$name] = implode('/', [
                $row->getAttribute('aria-level'),
                $row->getAttribute('aria-setsize'),
                $row->getAttribute('aria-posinset'),
                $row->getAttribute('aria-expanded') ?: '-',
                $row->getAttribute('tabindex'),
                $row->hasAttribute('data-ds-row-hidden') ? 'hidden' : 'shown',
            ]);
        }

        return $out;
    }

    #[Test]
    public function it_counts_siblings_hides_rows_under_a_closed_row_and_keeps_one_stop(): void
    {
        $x = $this->rows(
            $this->row(1, 'Acme', ':open="true"')
            .$this->row(2, 'UK', ':expandable="true"')
            .$this->row(3, 'London')
            .$this->row(2, 'DE')
            .$this->row(1, 'Globex')
        );

        $this->assertSame([
            'Acme' => '1/2/1/true/0/shown',
            'UK' => '2/2/1/false/-1/shown',
            'London' => '3/1/1/-/-1/hidden',
            'DE' => '2/2/2/-/-1/shown',
            'Globex' => '1/2/2/-/-1/shown',
        ], $this->places($x));
        $this->assertSame(1, $x->query('//table[@role="treegrid"]')->length);
        $this->assertSame('Accounts', trim($x->query('//caption')->item(0)->textContent));
    }

    #[Test]
    public function a_toggle_only_on_a_row_with_rows_under_it_named_by_its_cell(): void
    {
        $x = $this->rows($this->row(1, 'Acme', ':expandable="true"').$this->row(2, 'UK'));

        $toggles = $x->query('//button[@data-ds-treegrid-toggle]');
        $this->assertSame(1, $toggles->length);
        $this->assertSame('-1', $toggles->item(0)->getAttribute('tabindex'));
        $this->assertStringContainsString('Acme', $toggles->item(0)->textContent);
    }

    #[Test]
    public function it_refuses_a_level_that_jumps(): void
    {
        $this->expectExceptionMessageMatches('/level/i');
        $this->rows($this->row(1, 'Acme', ':open="true"').$this->row(3, 'London'));
    }

    #[Test]
    public function it_refuses_rows_under_a_row_that_says_it_has_none(): void
    {
        $this->expectExceptionMessageMatches('/expandable/');
        $this->rows($this->row(1, 'Acme').$this->row(2, 'UK'));
    }

    #[Test]
    public function it_refuses_a_parent_that_does_not_match_the_order(): void
    {
        $this->expectExceptionMessageMatches('/parent/');
        $this->rows(
            '<x-ds::table-row id="a" :level="1" :open="true"><x-ds::table-cell>A</x-ds::table-cell></x-ds::table-row>'
            .'<x-ds::table-row id="b" :level="2" parent="z"><x-ds::table-cell>B</x-ds::table-cell></x-ds::table-row>'
        );
    }
}
