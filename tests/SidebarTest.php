<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * ds::sidebar and what its children draw for it: the rail's starting state
 * from PHP (nav-item and sub-nav `collapsed`), one trigger with both looks
 * for the switchers (`compactWhen`), the state handed down through @aware,
 * and the cookie. The live toggle, the drawer and the cookie write are driven
 * in test-behaviour.mjs.
 */
final class SidebarTest extends TestCase
{
    private const ITEM = '<x-ds::nav-item href="/" label="Home" badge="4" collapsedWhen="rail" %s><x-slot:icon><x-ds::icon name="home" /></x-slot:icon></x-ds::nav-item>';

    /** The opening tag of the first element matching. */
    private function tag(string $html, string $pattern): string
    {
        preg_match($pattern, $html, $m);

        return $m[0] ?? '';
    }

    #[Test]
    public function a_nav_item_with_an_expression_draws_its_starting_state_on_the_server(): void
    {
        $open = Blade::render(sprintf(self::ITEM, ''));
        $this->assertStringContainsString('w-full gap-3 px-2 py-2"', $this->tag($open, '/<a\b[^>]*>/s'));
        $this->assertStringNotContainsString('display: none', $open);

        $shut = Blade::render(sprintf(self::ITEM, ':collapsed="true"'));
        $a = $this->tag($shut, '/<a\b[^>]*>/s');
        $this->assertStringContainsString('size-8 justify-center p-2"', $a);
        $this->assertStringNotContainsString('px-2 py-2"', $a);
        // The label and the badge, both hidden until the expression says otherwise.
        $this->assertSame(2, substr_count($shut, 'style="display: none" x-show="!(rail)"'));

        // The object form, which removes the server's set; the string form only adds.
        $this->assertStringContainsString(":class=\"{ 'size-8 justify-center p-2': rail, 'w-full gap-3 px-2 py-2': !(rail) }\"", $a);
    }

    #[Test]
    public function a_sub_nav_starting_collapsed_shows_the_link_and_hides_the_disclosure(): void
    {
        $html = Blade::render('<x-ds::sub-nav label="Reports" collapsedWhen="rail" :collapsed="true"><x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon><x-ds::nav-item href="/r" label="Revenue" collapsedWhen="rail" :collapsed="true" /></x-ds::sub-nav>');

        $this->assertStringContainsString('style="display: none"', $this->tag($html, '/<button\b[^>]*>/s'));
        $link = $this->tag($html, '/<a\s+href="\/r"\s+title="Reports"[^>]*>/s');
        $this->assertNotSame('', $link);
        $this->assertStringNotContainsString('x-cloak', $link);
        $this->assertStringContainsString('display: none', $this->tag($html, '/<div\b[^>]*role="group"[^>]*>/s'));
    }

    #[Test]
    public function the_switchers_draw_one_trigger_with_both_looks(): void
    {
        $teams = Blade::render('<x-ds::team-switcher :teams="[[\'id\' => 1, \'name\' => \'Acme\']]" compactWhen="rail" :compact="true" />');
        $this->assertSame(1, substr_count($teams, 'data-ds-team-trigger'));
        $this->assertStringContainsString("x-bind:class=\"{ 'inline-block': rail, 'block w-full min-w-0': !(rail) }\"", $teams);
        $this->assertStringContainsString("x-bind:class=\"{ 'sr-only': rail }\"", $teams);
        $this->assertMatchesRegularExpression('/<span class="min-w-0 flex-1 sr-only"/', $teams);

        $menu = Blade::render('<x-ds::user-menu name="Ada Lovelace" email="ada@example.com" compactWhen="rail" />');
        $trigger = $this->tag($menu, '/<button\b[^>]*data-ds-user-menu-trigger[^>]*>/s');
        $this->assertStringContainsString('w-full gap-2.5 rounded-control p-1.5', $trigger);
        $this->assertStringNotContainsString(' aria-label=', $trigger);
        $this->assertStringContainsString('x-bind:aria-label="(rail) ? &quot;Ada Lovelace&quot; : null"', $trigger);
        $this->assertStringContainsString('x-show="!(rail)"', $menu);
    }

    #[Test]
    public function children_of_a_collapsible_sidebar_follow_it_and_others_do_not(): void
    {
        $blade = <<<'BLADE'
            <x-ds::sidebar %s>
                <x-slot:header><x-ds::team-switcher :teams="[['id' => 1, 'name' => 'Acme']]" /></x-slot:header>
                <x-ds::nav-item href="/" label="Home"><x-slot:icon><x-ds::icon name="home" /></x-slot:icon></x-ds::nav-item>
                <x-slot:footer><x-ds::user-menu name="Ada" /></x-slot:footer>
            </x-ds::sidebar>
            BLADE;

        $plain = Blade::render(sprintf($blade, ''));
        $this->assertStringNotContainsString('collapsed', preg_replace('/^.*?<nav /s', '', $plain));
        $this->assertStringNotContainsString('aria-label="Collapse sidebar"', $plain);

        $folding = Blade::render(sprintf($blade, ':collapsible="true"'));
        $this->assertStringContainsString("'w-full gap-3 px-2 py-2': !(collapsed)", $folding);
        $this->assertStringContainsString("'sr-only': collapsed", $folding);
        $this->assertStringContainsString("'rounded-full': collapsed", $folding);
        $this->assertStringContainsString('aria-pressed="false"', $this->tag($folding, '/<button\b[^>]*data-ds-sidebar-collapse[^>]*>/s'));

        $folded = Blade::render(sprintf($blade, ':collapsible="true" :collapsed="true"'));
        $this->assertStringContainsString('data-ds-sidebar-collapsed="true"', $folded);
        $this->assertStringContainsString('size-8 justify-center p-2"', $this->tag($folded, '/<a\s+href="\/"[^>]*>/s'));
        $this->assertStringContainsString('aria-pressed="true"', $this->tag($folded, '/<button\b[^>]*data-ds-sidebar-collapse[^>]*>/s'));
    }

    #[Test]
    public function the_cookie_decides_the_starting_width(): void
    {
        $blade = '<x-ds::sidebar :collapsible="true" cookie="rail" %s><x-ds::nav-item href="/" label="Home" /></x-ds::sidebar>';

        $this->app['request']->cookies->set('rail', 'collapsed');
        $this->assertStringContainsString('data-ds-sidebar-collapsed="true"', Blade::render(sprintf($blade, '')));

        $this->app['request']->cookies->set('rail', 'expanded');
        $this->assertStringNotContainsString('data-ds-sidebar-collapsed="true"', Blade::render(sprintf($blade, ':collapsed="true"')));

        $this->app['request']->cookies->set('rail', 'nonsense');
        $this->assertStringContainsString('data-ds-sidebar-collapsed="true"', Blade::render(sprintf($blade, ':collapsed="true"')));
    }

    #[Test]
    public function it_is_one_nav_named_by_its_label_with_its_id_on_the_panel(): void
    {
        $html = Blade::render('<x-ds::sidebar id="side" label="Workspace" menuLabel="Navigation" drawerBelow="md" class="extra"><x-ds::nav-item href="/" label="Home" /></x-ds::sidebar>');

        $this->assertSame(1, substr_count($html, '<nav '));
        $this->assertStringContainsString('<nav aria-label="Workspace"', $html);
        $this->assertSame(1, substr_count($html, 'id="side"'));
        $this->assertStringContainsString('data-ds-sidebar-panel', $this->tag($html, '/<div\s+id="side"[^>]*>/s'));
        $this->assertStringContainsString('<p id="side-title" class="text-title text-fg">Navigation</p>', $html);
        $this->assertStringContainsString('max-md:[@media(scripting:enabled)]:fixed', $html);
        $this->assertStringContainsString(' extra"', $this->tag($html, '/<div\b[^>]*data-ds-sidebar\b[^>]*>/s'));
    }

    #[Test]
    public function a_rail_at_every_width_has_no_drawer(): void
    {
        $html = Blade::render('<x-ds::sidebar :drawerBelow="false"><x-ds::nav-item href="/" label="Home" /></x-ds::sidebar>');

        $this->assertStringNotContainsString('scripting:enabled', $html);
        $this->assertStringContainsString('class="sticky top-0', $html);
    }

    #[Test]
    public function it_refuses_what_it_cannot_draw(): void
    {
        foreach ([
            '<x-ds::sidebar drawerBelow="2xl" />' => 'drawerBelow',
            '<x-ds::sidebar width="15rem; color: red" />' => 'width',
            '<x-ds::sidebar railWidth="wide" />' => 'railWidth',
        ] as $blade => $prop) {
            try {
                Blade::render($blade);
                $this->fail("{$prop} was accepted");
            } catch (\Throwable $e) {
                $this->assertStringContainsString($prop, $e->getMessage());
            }
        }
    }
}
