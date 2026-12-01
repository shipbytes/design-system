<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 30C changed a long list of existing components (the shell's nav
 * items and switchers, the table, page-header, save-bar, drawer, popover,
 * bottom-nav, toast, alert, dropdown-item, panel, input, button, select and
 * the charts' values table), each meant to leave a component that does not
 * ask for the new thing exactly as it was.
 *
 * The fixture is every specimen that existed before the batch, rendered from
 * the views before the first change: one file, so a change to ANY of them
 * shows up here, not only in the component someone thought to check. Ids are
 * normalised (an unbound control's is random); nothing else is.
 *
 * A deliberate change of output edits the fixture in the same commit and is
 * listed in the PR under "Output changes". New specimens get new keys and are
 * not in this list.
 */
final class SpecimensUnchangedTest extends TestCase
{
    /** The specimens as they were named before the batch. */
    public const KEYS = [
        'button/variants', 'button/tones', 'button/sizes', 'button/states', 'pagination/links', 'pagination/livewire',
        'icon/sizes', 'icon/variants', 'icon/fallback', 'badge/tones', 'badge/variants', 'alert/tones', 'input/all',
        'input/reveal', 'password-strength/all', 'otp-input/all', 'tag-input/all', 'copy-button/all', 'rating/all',
        'chip-group/all', 'radio-cards/all', 'segmented-control/all', 'button-group/all', 'toolbar/all',
        'toggle-group/all', 'number-field/all', 'panel/all', 'stat-tile/all', 'table/all', 'table/sortable',
        'nav-item/all', 'sub-nav/all', 'sheet/all', 'bottom-nav/all', 'bottom-nav/badges', 'modal/all', 'avatar/all',
        'avatar/xl', 'avatar-group/all', 'progress/bar', 'progress/circle', 'usage-meter/all', 'stepper/horizontal',
        'stepper/vertical', 'breadcrumb/all', 'empty-state/all', 'skeleton/all', 'skeleton/shimmer', 'checkbox/all',
        'checkbox/slots', 'checkbox-group/all', 'checkbox/hidden-label', 'radio/all', 'tabs/panels',
        'tabs/navigation', 'drawer/all', 'tooltip/all', 'toast/all', 'toast/undo', 'shimmer/all', 'loader/all',
        'skeleton-swap/all', 'trial-banner/bar', 'trial-banner/card', 'upgrade-prompt/all', 'checklist/all',
        'select/all', 'switch/messages', 'switch/all', 'accordion/all', 'combobox/all', 'file-upload/all',
        'avatar-upload/all', 'date-picker/all', 'date-picker/options', 'calendar/all', 'dropdown/all', 'popover/all',
        'hover-card/all', 'context-menu/all', 'theme-switcher/all', 'announcement-bar/all', 'confirm-button/all',
        'hold-button/all', 'confirm-popover/all', 'counter/all', 'sparkline/all', 'sparkline/in-a-stat-tile',
        'gauge/all', 'activity-heatmap/all', 'bar-chart/all', 'line-chart/all', 'donut-chart/all', 'split-bar/all',
        'waffle-chart/all', 'activity-rings/all', 'slope-chart/all', 'funnel-chart/all', 'radar-chart/all',
        'treemap/all', 'timeline/all', 'tree/all', 'filter-bar/all', 'input/clearable', 'code-block/all', 'kbd/all',
        'expandable-text/all', 'panel/collapsible', 'slider/single', 'slider/range', 'time-picker/all',
        'inline-edit/all', 'scroll-area/all', 'command-palette/all', 'sortable-list/all', 'split/all', 'button/icon',
        'button-group/expanding', 'avatar/initials', 'theme-switcher/menu', 'swap-button/all', 'icon-swap/all',
        'user-menu/all', 'team-switcher/all', 'money-input/all', 'phone-input/all', 'shortcut-input/all',
        'mention-input/all', 'color-picker/all', 'slider/histogram', 'input/expanding', 'kbd/shortcut', 'sheet/snap',
        'share-sheet/all', 'swipe-actions/all', 'pull-refresh/all', 'table/tree', 'json-viewer/all',
        'presence-stack/all', 'avatar/status', 'metric-ticker/all', 'stat-tile/rising-and-trend', 'stat-tile/roll',
        'photo-grid/all', 'lightbox/all', 'link-preview/all', 'audio-player/all', 'dictation-button/all',
        'reasoning/all', 'agent-status/all', 'tool-call/all', 'agent-plan/all', 'agent-timeline/all',
        'starter-prompts/all', 'sources/all', 'response-feedback/all', 'agent-handoff/all', 'generation-stats/all',
        'api-key-field/all', 'provider-status/all', 'top-nav/all', 'page-header/all', 'save-bar/all',
        'selection-bar/all', 'file-upload/rows', 'notification-list/all', 'button/badge',
    ];

    public static function render(string $blade): string
    {
        $html = Blade::render($blade);
        $html = preg_replace('/ds-theme-[a-z0-9]{8}/', 'ds-theme-ID', $html);
        // The checklist numbers its groups per request, not per render.
        $html = preg_replace('/ds-checklist-[0-9a-f]{8}-\d+/', 'ds-checklist-ID-N', $html);

        return preg_replace('/\b(ds-(?:[a-z]+-)*)[0-9a-f]{8}\b/', '$1ID', $html);
    }

    public static function snapshot(): string
    {
        $all = Specimens::all();
        $out = '';

        foreach (self::KEYS as $key) {
            $out .= "<!-- {$key} -->\n".self::render($all[$key])."\n";
        }

        return $out;
    }

    /** @return array<string, string> key => rendered */
    public static function split(string $snapshot): array
    {
        $parts = preg_split('/^<!-- (\S+) -->\n/m', $snapshot, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $out = [];
        for ($i = 0; $i + 1 < count($parts); $i += 2) {
            $out[$parts[$i]] = $parts[$i + 1];
        }

        return $out;
    }

    #[Test]
    public function every_specimen_from_before_the_batch_renders_as_it_did(): void
    {
        // Gzipped: six megabytes of markup, of which almost all repeats.
        $before = self::split(gzdecode(file_get_contents(__DIR__.'/Fixtures/specimens-before-30c.html.gz')));
        $now = self::split(self::snapshot());

        $this->assertSame(self::KEYS, array_keys($before));

        // A relative time is the clock's, not the markup's: "5 hours ago"
        // at one run is "6 hours ago" at the next.
        $clock = fn (string $html) => preg_replace('/>\s*(?:about )?\d+ (?:second|minute|hour|day|week|month|year)s? (?:ago|from now)\s*</', '>RELATIVE<', $html);

        foreach (self::KEYS as $key) {
            $this->assertSame($clock($before[$key]), $clock($now[$key]), "{$key} renders differently");
        }
    }
}
