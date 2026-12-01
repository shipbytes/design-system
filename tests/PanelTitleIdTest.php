<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::panel `titleId`, and a subtitle that wraps. */
final class PanelTitleIdTest extends TestCase
{
    #[Test]
    public function the_heading_takes_the_id(): void
    {
        $html = Blade::render('<x-ds::panel title="Members" titleId="members-title"><table aria-labelledby="members-title"></table></x-ds::panel>');

        $this->assertStringContainsString('<h2 id="members-title" class="text-section text-balance text-fg">Members</h2>', $html);
    }

    #[Test]
    public function a_collapsible_panel_s_heading_takes_it_too(): void
    {
        $html = Blade::render('<x-ds::panel title="Advanced" titleId="adv" :collapsible="true">Body</x-ds::panel>');

        $this->assertStringContainsString('<h2 id="adv" class="flex min-w-0 flex-1">', $html);
    }

    #[Test]
    public function without_it_the_heading_is_as_it_was(): void
    {
        $html = Blade::render('<x-ds::panel title="Members">Rows</x-ds::panel>');

        $this->assertStringContainsString('<h2 class="text-section text-balance text-fg">Members</h2>', $html);
    }

    #[Test]
    public function the_subtitle_wraps(): void
    {
        $html = Blade::render('<x-ds::panel title="Billing" subtitle="Card ending 4242, expires 08/27" icon="credit-card">Body</x-ds::panel>');

        $this->assertStringContainsString('<p class="text-meta text-pretty text-fg-muted">Card ending 4242, expires 08/27</p>', $html);
        $this->assertStringNotContainsString('truncate text-meta', $html);
    }
}
