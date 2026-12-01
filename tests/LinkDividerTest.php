<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::link and ds::divider: what each prints, and what it refuses. */
final class LinkDividerTest extends TestCase
{
    #[Test]
    public function a_link_needs_somewhere_to_go(): void
    {
        $this->expectExceptionMessage('ds::link needs an `href`');
        Blade::render('<x-ds::link>Nowhere</x-ds::link>');
    }

    #[Test]
    public function a_link_prints_nothing_around_itself(): void
    {
        $html = Blade::render('<p>(<x-ds::link href="/t">terms</x-ds::link>).</p>');

        $this->assertStringStartsWith('<p>(<a', $html);
        $this->assertStringEndsWith('>terms</a>).</p>', $html);
        $this->assertStringNotContainsString('target=', $html);
    }

    #[Test]
    public function an_external_link_opens_a_new_tab_and_says_so(): void
    {
        $html = Blade::render('<x-ds::link href="https://x.test" external externalLabel="(nouvel onglet)">Docs</x-ds::link>');

        $this->assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('<span class="sr-only"> (nouvel onglet)</span>', $html);
        $this->assertMatchesRegularExpression('/<svg aria-hidden="true"/', $html);
    }

    #[Test]
    public function each_variant_has_its_colour_and_the_size_is_inherited_unless_set(): void
    {
        $this->assertStringContainsString('text-accent hover:text-accent-hover"', Blade::render('<x-ds::link href="/">a</x-ds::link>'));
        $this->assertStringContainsString('text-fg-body hover:text-fg text-meta"', Blade::render('<x-ds::link href="/" variant="muted" size="sm">a</x-ds::link>'));
        $this->assertStringContainsString('text-on-danger-tint"', Blade::render('<x-ds::link href="/" variant="danger">a</x-ds::link>'));
        $this->assertStringNotContainsString('text-body', Blade::render('<x-ds::link href="/">a</x-ds::link>'));
    }

    #[Test]
    public function a_divider_is_hidden_unless_it_separates_groups(): void
    {
        $plain = Blade::render('<x-ds::divider />');
        $this->assertStringContainsString('aria-hidden="true"', $plain);
        $this->assertStringNotContainsString('role=', $plain);

        $meaningful = Blade::render('<x-ds::divider :decorative="false" />');
        $this->assertStringContainsString('role="separator"', $meaningful);
        $this->assertStringNotContainsString('aria-orientation', $meaningful);

        $vertical = Blade::render('<x-ds::divider orientation="vertical" :decorative="false" />');
        $this->assertStringContainsString('aria-orientation="vertical"', $vertical);
        $this->assertStringContainsString('w-px self-stretch', $vertical);
    }

    #[Test]
    public function a_labelled_divider_is_read_as_its_word(): void
    {
        $html = Blade::render('<x-ds::divider label="or" :decorative="false" />');

        $this->assertStringNotContainsString('role=', $html);
        $this->assertSame(2, substr_count($html, '<span aria-hidden="true"'));
        $this->assertStringContainsString('<span class="shrink-0">or</span>', $html);
    }
}
