<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::page-header `sticky`: where it stops. */
final class PageHeaderStickyTest extends TestCase
{
    #[Test]
    public function it_stops_at_the_offset_a_shell_sets_or_at_the_top(): void
    {
        $html = Blade::render('<x-ds::page-header title="Issues" :sticky="true" />');

        $this->assertStringContainsString('sticky top-(--ds-sticky-offset,0px)', $html);
        $this->assertStringNotContainsString('style=', $html);
    }

    #[Test]
    public function a_sticky_offset_sets_the_variable_on_the_header(): void
    {
        $html = Blade::render('<x-ds::page-header title="Issues" :sticky="true" stickyOffset="3.5rem" />');

        $this->assertStringContainsString('style="--ds-sticky-offset: 3.5rem;"', $html);
    }

    #[Test]
    public function an_offset_without_sticky_prints_nothing(): void
    {
        $html = Blade::render('<x-ds::page-header title="Issues" stickyOffset="3.5rem" />');

        $this->assertStringNotContainsString('--ds-sticky-offset', $html);
    }

    #[Test]
    public function an_offset_that_is_not_a_length_is_refused(): void
    {
        $this->expectExceptionMessage('takes a length');
        Blade::render('<x-ds::page-header title="Issues" :sticky="true" stickyOffset="3.5rem; color: red" />');
    }
}
