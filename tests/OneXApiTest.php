<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase as Base;

/**
 * The 1.x API, held. tests/Fixtures/api-1x.json is every prop and slot of the
 * forty-one components the v1 tags shipped, read from `origin/master`'s views
 * when 2.0 was assembled. Nothing of it may disappear in 2.0: a removed or
 * renamed prop is the one break a consumer cannot see in a diff of their own.
 *
 * The other half: a prop 2.0 added to a 1.x component is a name that used to
 * fall through to the root element as an attribute (`label` on bottom-nav,
 * `value` on table-row). Each one is listed in docs/components/upgrading.md,
 * so a consumer who passed that attribute finds out why it stopped printing.
 */
final class OneXApiTest extends Base
{
    private const ROOT = __DIR__.'/..';

    /** @return array<string, array{props: list<string>, slots: list<string>}> */
    private static function oneX(): array
    {
        return json_decode((string) file_get_contents(self::ROOT.'/tests/Fixtures/api-1x.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return list<string> */
    private static function propsOf(string $component): array
    {
        $source = (string) file_get_contents(self::ROOT."/resources/views/components/{$component}.blade.php");
        preg_match('/@props\(\[(.*?)^\]\)/ms', $source, $block);
        // Keys only: a string followed by `=>`, or a bare one followed by a
        // comma or the end, at the top of the array. Comments are dropped first.
        $body = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $block[1] ?? '');
        preg_match_all("/^\s*'([a-zA-Z][\w-]*)'\s*(?:=>|,|$)/m", (string) $body, $declared);

        return $declared[1];
    }

    #[Test]
    public function every_1x_component_still_exists_with_every_prop_and_slot(): void
    {
        $missing = [];

        foreach (self::oneX() as $component => $api) {
            $file = self::ROOT."/resources/views/components/{$component}.blade.php";

            if (! is_file($file)) {
                $missing[] = "{$component}: the component is gone";

                continue;
            }

            $props = self::propsOf($component);
            foreach ($api['props'] as $prop) {
                if (! in_array($prop, $props, true)) {
                    $missing[] = "{$component}: prop `{$prop}` is no longer declared";
                }
            }

            $source = (string) file_get_contents($file);
            foreach ($api['slots'] as $slot) {
                if (! preg_match('/\$'.preg_quote($slot, '/').'\b/', $source)) {
                    $missing[] = "{$component}: slot `{$slot}` is no longer rendered";
                }
            }
        }

        $this->assertSame([], $missing, "A 1.x prop or slot went missing:\n".implode("\n", $missing));
    }

    #[Test]
    public function every_prop_added_to_a_1x_component_is_named_in_the_upgrade_guide(): void
    {
        $guide = (string) file_get_contents(self::ROOT.'/docs/components/upgrading.md');
        preg_match('/^## Names that stopped being attributes$(.*?)^## /ms', $guide, $section);
        $this->assertNotEmpty($section, 'upgrading.md needs its "Names that stopped being attributes" section');

        $unlisted = [];
        foreach (self::oneX() as $component => $api) {
            $added = array_diff(self::propsOf($component), $api['props']);
            preg_match('/^\|\s*`'.preg_quote($component, '/').'`\s*\|([^\n]*)$/m', $section[1], $row);

            foreach ($added as $prop) {
                if (! isset($row[1]) || ! str_contains($row[1], "`{$prop}`")) {
                    $unlisted[] = "{$component}: `{$prop}`";
                }
            }
        }

        $this->assertSame([], $unlisted, "Props added to 1.x components that upgrading.md does not list:\n".implode("\n", $unlisted));
    }
}
