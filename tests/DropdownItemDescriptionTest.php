<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::dropdown-item `description`: a second line, read as its description. */
final class DropdownItemDescriptionTest extends TestCase
{
    #[Test]
    public function it_is_named_by_its_label_and_described_by_the_line(): void
    {
        $html = Blade::render('<x-ds::dropdown-item description="Copies the fields">Duplicate</x-ds::dropdown-item>');

        preg_match('/aria-labelledby="([^"]+)" aria-describedby="([^"]+)"/', $html, $m);
        $this->assertCount(3, $m);
        $this->assertMatchesRegularExpression('/id="'.preg_quote($m[1]).'" class="block truncate">Duplicate</', $html);
        $this->assertMatchesRegularExpression('/id="'.preg_quote($m[2]).'" class="block text-meta text-fg-muted">Copies the fields</', $html);
    }

    #[Test]
    public function the_same_item_twice_has_two_sets_of_ids(): void
    {
        $item = '<x-ds::dropdown-item description="Copies the fields">Duplicate</x-ds::dropdown-item>';
        preg_match_all('/id="([^"]+)"/', Blade::render($item.$item), $m);

        $this->assertCount(4, $m[1]);
        $this->assertCount(4, array_unique($m[1]));
    }

    #[Test]
    public function its_own_id_is_the_stem(): void
    {
        $html = Blade::render('<x-ds::dropdown-item id="dup" description="Copies the fields">Duplicate</x-ds::dropdown-item>');

        $this->assertStringContainsString('aria-labelledby="dup-label" aria-describedby="dup-description"', $html);
    }

    #[Test]
    public function without_one_it_is_as_it_was(): void
    {
        $html = Blade::render('<x-ds::dropdown-item>Duplicate</x-ds::dropdown-item>');

        $this->assertStringNotContainsString('aria-describedby', $html);
        $this->assertStringContainsString('<span class="min-w-0 flex-1 truncate">Duplicate</span>', $html);
    }
}
