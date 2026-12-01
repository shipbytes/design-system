<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::drawer: its name, and the header bar only a title brings. */
final class DrawerNameTest extends TestCase
{
    #[Test]
    public function a_drawer_with_no_name_is_refused(): void
    {
        $this->expectExceptionMessage('ds::drawer needs a name');
        Blade::render('<x-ds::drawer open="o">Body</x-ds::drawer>');
    }

    #[Test]
    public function a_label_names_it_and_there_is_no_header_bar(): void
    {
        $html = Blade::render('<x-ds::drawer open="o" label="Notifications">Body</x-ds::drawer>');

        $this->assertStringContainsString('aria-label="Notifications"', $html);
        $this->assertSame(1, substr_count($html, 'aria-label="Notifications"'));
        $this->assertStringNotContainsString('aria-labelledby', $html);
        $this->assertStringNotContainsString('border-b border-divider px-5 py-4', $html);
        $this->assertMatchesRegularExpression('/class="absolute end-3 top-3[^"]*"\s+aria-label="Close"/', $html);
    }

    #[Test]
    public function an_aria_label_is_read_as_the_label(): void
    {
        $html = Blade::render('<x-ds::drawer open="o" aria-label="Filters">Body</x-ds::drawer>');

        $this->assertSame(1, substr_count($html, 'aria-label="Filters"'));
    }

    #[Test]
    public function a_title_keeps_its_bar_and_names_it_by_its_heading(): void
    {
        $html = Blade::render('<x-ds::drawer open="o" title="Filters">Body</x-ds::drawer>');

        $this->assertStringContainsString('aria-labelledby="', $html);
        $this->assertStringNotContainsString('aria-label="Filters"', $html);
        $this->assertStringContainsString('border-b border-divider px-5 py-4', $html);
    }

    #[Test]
    public function an_undismissible_drawer_with_no_title_has_no_close(): void
    {
        $html = Blade::render('<x-ds::drawer open="o" label="Steps" :dismissible="false">Body</x-ds::drawer>');

        $this->assertStringNotContainsString('aria-label="Close"', $html);
    }
}
