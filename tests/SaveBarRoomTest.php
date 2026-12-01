<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::save-bar: clean, it is out of the flow as well as out of sight. */
final class SaveBarRoomTest extends TestCase
{
    #[Test]
    public function it_is_sticky_only_while_dirty_and_out_of_the_flow_while_clean(): void
    {
        $html = Blade::render('<form id="f"><x-ds::save-bar /></form>');

        $this->assertStringContainsString('data-[ds-save-bar=floating]:data-ds-dirty:sticky', $html);
        $this->assertStringContainsString('data-[ds-save-bar=floating]:not-data-ds-dirty:absolute', $html);
        $this->assertStringNotContainsString('data-[ds-save-bar=floating]:sticky', $html);
    }
}
