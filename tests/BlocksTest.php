<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Every state of every block, rendered the way a host renders it, and held
 * to what a whole screen owes its reader: it compiles, its ids are unique,
 * every control has a name, every reference resolves, an error is tied to
 * its field, and a page has one h1, one main and no skipped heading level.
 *
 * And the docs page shows exactly the views that were rendered here: the
 * markup a reader copies is the markup this test compiled.
 */
final class BlocksTest extends TestCase
{
    /** Every control that needs a name a screen reader can say. */
    private const CONTROLS = 'input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]), '
        .'select, textarea, [role=combobox], [role=slider], [role=spinbutton], [role=switch], [role=textbox], [role=listbox], [role=radiogroup]';

    /*
     * Gaps in components the audit finds on a block, which a block cannot fix
     * from outside and a fix would change the component's output: listed for
     * the polish batch, not hidden. Pattern => what is wrong. Each must still
     * occur (every_known_component_gap_is_still_there), so a fix removes it.
     */
    private const KNOWN = [
        '/^input#ds-[0-9a-f]+\[name=(logo|photo)\] has no accessible name$/' => 'avatar-upload: the file input before the script is not tied to its label (needs aria-labelledby="{id}-label")',
    ];

    public static function states(): array
    {
        $cases = [];

        foreach (Blocks::all() as $slug => $manifest) {
            foreach (array_keys($manifest['states']) as $state) {
                $cases["{$slug}/{$state}"] = [$slug, $state];
            }
        }

        return $cases;
    }

    public static function blocks(): array
    {
        return array_map(fn ($slug) => [$slug], array_combine(array_keys(Blocks::all()), array_keys(Blocks::all())));
    }

    #[Test]
    public function there_are_blocks(): void
    {
        // A glob that finds nothing would make every test below pass vacuously.
        $this->assertNotEmpty(Blocks::all(), 'no block found under scripts/blocks/*/block.php');
    }

    #[Test]
    #[DataProvider('states')]
    public function it_renders_a_whole_accessible_screen(string $slug, string $state): void
    {
        $html = Blocks::render($slug, $state);

        $this->assertDoesNotMatchRegularExpression('/<x-[a-z]/', $html, 'an uncompiled component tag came through as text');

        $problems = array_values(array_filter(
            self::audit($html, Blocks::manifest($slug)['page']),
            fn ($problem) => self::known($problem) === null,
        ));

        $this->assertSame([], $problems, "{$slug} ({$state}):\n".implode("\n", $problems));
    }

    #[Test]
    public function every_known_component_gap_is_still_there(): void
    {
        // A KNOWN entry outlives its fix only until this test runs: then it
        // must go, so the audit checks that spot again.
        $seen = [];
        foreach (Blocks::all() as $slug => $manifest) {
            foreach (array_keys($manifest['states']) as $state) {
                foreach (self::audit(Blocks::render($slug, $state), $manifest['page']) as $problem) {
                    $seen[self::known($problem) ?? ''] = true;
                }
            }
        }

        foreach (self::KNOWN as $pattern => $why) {
            $this->assertArrayHasKey($pattern, $seen, "no block shows the known gap \"{$why}\" any more: remove it from BlocksTest::KNOWN");
        }
    }

    /** The KNOWN pattern a problem matches, if any. */
    private static function known(string $problem): ?string
    {
        foreach (array_keys(self::KNOWN) as $pattern) {
            if (preg_match($pattern, $problem)) {
                return $pattern;
            }
        }

        return null;
    }

    #[Test]
    #[DataProvider('blocks')]
    public function its_docs_page_shows_the_views_it_renders(string $slug): void
    {
        $path = Blocks::page($slug);
        $this->assertFileExists($path, "a block needs docs/components/block-{$slug}.md");

        $page = file_get_contents($path);
        $synced = Blocks::synced($slug);

        $this->assertNotNull($synced, "docs/components/block-{$slug}.md has no \"".Blocks::MARKUP_HEADING.'" section');
        $this->assertSame($synced, $page, "docs/components/block-{$slug}.md shows different markup from scripts/blocks/{$slug}/views: run `npm run build:blocks`");

        $this->assertStringContainsString("](../images/block-{$slug}.png)", $page, 'the page shows no screenshot');
        $this->assertFileExists(__DIR__."/../docs/images/block-{$slug}.png", 'run `npm run build:docs`');

        if (Blocks::manifest($slug)['phone']) {
            $this->assertStringContainsString("](../images/block-{$slug}-phone.png)", $page, 'a page block shows its phone-width screenshot');
            $this->assertFileExists(__DIR__."/../docs/images/block-{$slug}-phone.png", 'run `npm run build:docs`');
        }

        foreach (Blocks::manifest($slug)['extra'] as $state) {
            $this->assertStringContainsString("](../images/block-{$slug}-{$state}.png)", $page, "the page does not show the {$state} screenshot");
            $this->assertFileExists(__DIR__."/../docs/images/block-{$slug}-{$state}.png", 'run `npm run build:docs`');
        }

        foreach (Blocks::manifest($slug)['phoneExtra'] as $state) {
            $this->assertStringContainsString("](../images/block-{$slug}-{$state}-phone.png)", $page, "the page does not show the {$state} phone screenshot");
            $this->assertFileExists(__DIR__."/../docs/images/block-{$slug}-{$state}-phone.png", 'run `npm run build:docs`');
        }

        foreach (['## Built from', '## Wire it up'] as $heading) {
            $this->assertStringContainsString("\n{$heading}\n", $page, "the page has no \"{$heading}\" section");
        }

        // "Built from" links every component the views use, through its
        // parent's page for a sub-component, and none they do not.
        $start = strpos($page, "\n## Built from\n");
        $end = strpos($page, "\n## ", $start + 1);
        $builtFrom = substr($page, $start, ($end === false ? strlen($page) : $end) - $start);

        preg_match_all('/\]\(([a-z0-9-]+)\.md\)/', $builtFrom, $linked);
        $expected = array_values(array_unique(array_map(fn ($c) => Components::pageOf($c), Blocks::components($slug))));
        sort($expected);
        $linked = array_values(array_unique($linked[1]));
        sort($linked);

        $this->assertSame($expected, $linked, '"Built from" must link the page of every component the views use, and only those');
    }

    #[Test]
    public function the_docs_index_lists_every_block(): void
    {
        $index = file_get_contents(__DIR__.'/../docs/README.md');
        $blocks = substr($index, (int) strpos($index, "\n## Blocks\n"));

        $this->assertStringContainsString("\n## Blocks\n", $index, 'docs/README.md has no Blocks section');

        foreach (array_keys(Blocks::all()) as $slug) {
            $this->assertStringContainsString("](components/block-{$slug}.md)", $blocks, "docs/README.md's Blocks section has no row for {$slug}");
        }
    }

    /**
     * The seventeen blocks of the 2.0.0 build plan, by its numbers, with
     * the names the docs give them. Fixed here rather than read from
     * scripts/blocks/, so a block that goes missing fails rather than
     * shrinking the list.
     */
    private const PLANNED = [
        1 => ['sign-in', 'Sign in'],
        2 => ['sign-up', 'Sign up'],
        3 => ['two-factor-setup', 'Two-factor setup'],
        4 => ['app-shell-sidebar', 'App shell with sidebar'],
        5 => ['app-shell-top-nav', 'App shell with top nav'],
        6 => ['page-header', 'Page header'],
        7 => ['command-palette', 'Command palette'],
        8 => ['notification-center', 'Notification center'],
        9 => ['settings-page', 'Settings page'],
        10 => ['team-members', 'Team members'],
        11 => ['roles-permissions', 'Roles and permissions'],
        12 => ['api-keys', 'API keys'],
        13 => ['billing-overview', 'Billing overview'],
        14 => ['data-table-page', 'Data table page'],
        15 => ['metrics-dashboard', 'Metrics dashboard'],
        16 => ['multi-step-form', 'Multi-step form'],
        17 => ['every-input', 'Every input type'],
    ];

    #[Test]
    public function all_seventeen_planned_blocks_are_built_and_documented(): void
    {
        $docs = __DIR__.'/../docs';
        $slugs = array_column(self::PLANNED, 0);
        sort($slugs);
        $built = array_keys(Blocks::all());
        sort($built);
        $this->assertSame($slugs, $built, 'scripts/blocks/ holds exactly the seventeen planned blocks');

        $index = substr((string) file_get_contents("{$docs}/README.md"), (int) strpos((string) file_get_contents("{$docs}/README.md"), "\n## Blocks\n"));

        foreach (self::PLANNED as $number => [$slug, $name]) {
            $this->assertFileExists(__DIR__."/../scripts/blocks/{$slug}/block.php", "block {$number} has no specimen");
            $this->assertNotEmpty(Blocks::manifest($slug)['states'], "block {$number}'s specimen renders no state");

            $page = (string) file_get_contents(Blocks::page($slug));
            $this->assertStringStartsWith("# {$name}\n", $page, "block {$number}'s docs page is not titled {$name}");
            $this->assertNotNull(Blocks::synced($slug), "block {$number}'s docs page shows no markup");

            foreach (["block-{$slug}.png", "block-{$slug}-thumb.png"] as $image) {
                $this->assertFileExists("{$docs}/images/{$image}", "block {$number} has no {$image}: run `npm run build:docs`");
            }
            $this->assertStringContainsString("](../images/block-{$slug}.png)", $page, "block {$number}'s page does not show its screenshot");

            $this->assertMatchesRegularExpression(
                '/^\| \['.preg_quote($name, '/').'\]\(components\/block-'.$slug.'\.md\) \| [^|]+ \| !\[\]\(images\/block-'.$slug.'-thumb\.png\) \|$/m',
                $index,
                "the Blocks index has no row for {$name} with a line and its thumbnail",
            );

            $start = strpos($page, "\n## Built from\n");
            $this->assertNotFalse($start, "block {$number}'s page has no Built from");
            $end = strpos($page, "\n## ", $start + 1);
            $builtFrom = substr($page, $start, ($end === false ? strlen($page) : $end) - $start);
            preg_match_all('/\]\(([^)#]+)(#[^)]*)?\)/', $builtFrom, $links);
            $this->assertNotEmpty($links[1], "block {$number}'s Built from links nothing");

            foreach ($links[1] as $link) {
                $this->assertMatchesRegularExpression('/^[a-z0-9-]+\.md$/', $link, "block {$number}'s Built from links {$link}, not a component page");
                $this->assertStringStartsNotWith('block-', $link, "block {$number}'s Built from links another block, {$link}");
                $this->assertFileExists("{$docs}/components/{$link}", "block {$number}'s Built from links {$link}, which does not exist");
            }
        }
    }

    #[Test]
    public function the_every_input_block_uses_every_form_control(): void
    {
        /*
         * The form regression sheet. A spec that opens with the line
         * "**Form control.**" belongs to a component that takes input, and
         * that component must appear on the every-input block, so a new
         * control cannot ship without being drawn beside all the others.
         */
        $controls = [];

        foreach (glob(__DIR__.'/../specs/*.md') as $spec) {
            if (preg_match('/^\*\*Form control\.\*\*/m', file_get_contents($spec))) {
                $controls[] = basename($spec, '.md');
            }
        }

        $this->assertGreaterThan(20, count($controls), 'the "**Form control.**" line was found in too few specs to trust');

        $used = Blocks::components('every-input');
        $missing = array_values(array_diff($controls, $used));

        $this->assertSame([], $missing, 'form controls missing from scripts/blocks/every-input: '.implode(', ', $missing));
    }

    #[Test]
    public function the_audit_catches_what_it_claims_to(): void
    {
        // Proven on markup that breaks each rule, so a pass above means
        // something was looked at.
        $bad = '<main><h1>A</h1><h3>B</h3><input id="x"><input id="x"><p aria-describedby="nope">c</p>'
            .'<input type="email" aria-invalid="true" aria-label="Email"></main><main></main><h1>C</h1>';

        $found = implode("\n", self::audit($bad, true));

        foreach (['2 h1', '2 main', 'skips from h1 to h3', 'duplicate id "x"', 'input#x has no accessible name', 'aria-describedby points at "nope"', 'aria-invalid but no message'] as $rule) {
            $this->assertStringContainsString($rule, $found);
        }

        $this->assertSame([], self::audit('<main><h1>A</h1><label for="e">Email</label><input id="e"><label><input type="checkbox"> Yes</label><div aria-hidden="true"><input></div></main>', true));
    }

    /** @return list<string> */
    private static function audit(string $html, bool $page): array
    {
        $doc = \Dom\HTMLDocument::createFromString("<!doctype html><html><body>{$html}</body></html>", LIBXML_NOERROR);
        $problems = [];

        $describe = function (\Dom\Element $el): string {
            $id = $el->getAttribute('id');
            $name = $el->getAttribute('name');

            return strtolower($el->tagName).($id ? "#{$id}" : '').($name ? "[name={$name}]" : '');
        };
        $text = fn (?\Dom\Element $el) => $el ? trim(preg_replace('/\s+/', ' ', $el->textContent)) : '';

        // Ids. Those inside a template are not in the document until a
        // script stamps them, which the query below never enters.
        $ids = [];
        foreach ($doc->querySelectorAll('[id]') as $el) {
            $ids[$el->getAttribute('id')] = ($ids[$el->getAttribute('id')] ?? 0) + 1;
        }
        foreach ($ids as $id => $count) {
            if ($count > 1) {
                $problems[] = "duplicate id \"{$id}\" ({$count} elements)";
            }
        }

        // References that must land on something.
        foreach (['aria-labelledby', 'aria-describedby', 'aria-errormessage'] as $attribute) {
            foreach ($doc->querySelectorAll("[{$attribute}]") as $el) {
                foreach (preg_split('/\s+/', trim($el->getAttribute($attribute))) as $ref) {
                    if ($ref !== '' && ! isset($ids[$ref])) {
                        $problems[] = $describe($el)." {$attribute} points at \"{$ref}\", which is not on the page";
                    }
                }
            }
        }
        foreach ($doc->querySelectorAll('label[for]') as $label) {
            if (! isset($ids[$label->getAttribute('for')])) {
                $problems[] = "a label is for \"{$label->getAttribute('for')}\", which is not on the page";
            }
        }

        // Every control has a name.
        foreach ($doc->querySelectorAll(self::CONTROLS) as $el) {
            // Never exposed: nothing to name.
            if ($el->closest('[aria-hidden=true]') !== null) {
                continue;
            }

            $named = trim((string) $el->getAttribute('aria-label')) !== ''
                || $el->closest('label') !== null
                || ($el->getAttribute('id') && $doc->querySelector('label[for="'.addcslashes($el->getAttribute('id'), '"\\').'"]'));

            if (! $named && $el->getAttribute('aria-labelledby')) {
                $named = implode('', array_map(
                    fn ($ref) => $text($doc->getElementById($ref)) ?: (string) $doc->getElementById($ref)?->getAttribute('aria-label'),
                    preg_split('/\s+/', trim($el->getAttribute('aria-labelledby'))),
                )) !== '';
            }

            if (! $named && in_array(strtolower($el->tagName), ['fieldset'], true)) {
                $named = $text($el->querySelector('legend')) !== '';
            }

            if (! $named) {
                $problems[] = $describe($el).' has no accessible name';
            }
        }

        // An error is said where the field is.
        foreach ($doc->querySelectorAll('[aria-invalid=true]') as $el) {
            $refs = trim($el->getAttribute('aria-describedby').' '.$el->getAttribute('aria-errormessage'));
            $said = implode('', array_map(fn ($ref) => $text($doc->getElementById($ref)), $refs === '' ? [] : preg_split('/\s+/', $refs)));

            if ($said === '') {
                $problems[] = $describe($el).' has aria-invalid but no message tied to it';
            }
        }

        if ($page) {
            $h1 = $doc->querySelectorAll('h1')->length;
            if ($h1 !== 1) {
                $problems[] = "{$h1} h1 elements; a page has exactly one";
            }

            $mains = $doc->querySelectorAll('main, [role=main]')->length;
            if ($mains !== 1) {
                $problems[] = "{$mains} main landmarks; a page has exactly one";
            }

            $last = 0;
            foreach ($doc->querySelectorAll('h1, h2, h3, h4, h5, h6') as $heading) {
                $level = (int) $heading->tagName[1];
                if ($last && $level > $last + 1) {
                    $problems[] = "the heading \"{$text($heading)}\" skips from h{$last} to h{$level}";
                }
                $last = $level;
            }
        }

        return $problems;
    }
}
