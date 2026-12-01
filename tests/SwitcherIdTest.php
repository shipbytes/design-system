<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * An `id` passed to ds::team-switcher or ds::user-menu names the ids inside
 * them too (batch 27), as it already did for popover, sub-nav and the command
 * palette, so an app shell can draw its sidebar twice, in the rail and in the
 * phone's drawer, without two elements sharing an id.
 *
 * Without an `id` both render exactly as before: the fixture was written from
 * the views before the change. The session's CSRF token is random per test,
 * so it is masked.
 */
final class SwitcherIdTest extends TestCase
{
    private const TEAMS = "[['id' => 1, 'name' => 'Tidewater Ferries', 'meta' => 'Team plan'], ['id' => 2, 'name' => 'Island Lines', 'meta' => 'Starter']]";

    /** @return array<string, string> */
    public static function cases(): array
    {
        $teams = self::TEAMS;

        return [
            'team-switcher specimen' => Specimens::all()['team-switcher/all'],
            'team-switcher with a class' => "<x-ds::team-switcher :teams=\"{$teams}\" current=\"1\" name=\"team_id\" action=\"/current-team\" method=\"PUT\" class=\"w-full\" />",
            'user-menu' => <<<'BLADE'
                <x-ds::user-menu name="Mara Okafor" email="mara@example.com" plan="Team" signOutAction="/logout">
                    <x-ds::dropdown-item href="/profile">Profile</x-ds::dropdown-item>
                    <x-slot:csrf><input type="hidden" name="_token" value="t0k3n" /></x-slot:csrf>
                </x-ds::user-menu>
                <x-ds::user-menu name="Ines Duarte" meta="Admin" :compact="true" align="start" />
                BLADE,
        ];
    }

    private static function mask(string $html): string
    {
        return preg_replace('/name="_token" value="[^"]*"/', 'name="_token" value="…"', $html);
    }

    #[Test]
    public function without_an_id_both_render_exactly_as_before(): void
    {
        $fixture = __DIR__.'/Fixtures/switchers-before-id.html';
        $rendered = '';

        foreach (self::cases() as $name => $blade) {
            $rendered .= "<!-- {$name} -->\n".self::mask(Blade::render($blade))."\n";
        }

        if (getenv('DS_WRITE_FIXTURE')) {
            file_put_contents($fixture, $rendered);
        }

        $this->assertSame(file_get_contents($fixture), $rendered);
    }

    #[Test]
    public function an_id_names_every_id_inside_so_two_can_share_a_page(): void
    {
        $teams = self::TEAMS;
        $html = Blade::render(<<<BLADE
            <x-ds::team-switcher :teams="{$teams}" name="team_id" id="rail-team" />
            <x-ds::team-switcher :teams="{$teams}" name="team_id" id="drawer-team" />
            <x-ds::user-menu name="Mara Okafor" email="mara@example.com" id="rail-user" />
            <x-ds::user-menu name="Mara Okafor" email="mara@example.com" id="drawer-user" />
            BLADE);

        preg_match_all('/\sid="([^"]+)"/', $html, $ids);
        $this->assertSame([], array_keys(array_filter(array_count_values($ids[1]), fn ($n) => $n > 1)), 'an id is on the page twice');

        foreach (['rail-team', 'rail-team-list', 'rail-team-select', 'drawer-team-list', 'rail-user', 'rail-user-who', 'drawer-user-who'] as $id) {
            $this->assertContains($id, $ids[1]);
        }
        $this->assertStringContainsString('aria-labelledby="drawer-user-who"', $html);
    }
}
