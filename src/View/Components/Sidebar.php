<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * ds::sidebar — an app's navigation rail: a sticky column on a wide screen,
 * a drawer below `drawerBelow`, and one copy of the nav either way. The markup
 * is in resources/views/components/sidebar.blade.php.
 *
 * A class for the reason ButtonGroup is one: the nav items, sub-navs, team
 * switcher and user menu inside read `@aware(['dsSidebar'])`, a key only this
 * component has, so inside a collapsible sidebar they follow its `collapsed`
 * with no `collapsedWhen` / `compactWhen` written on each, and anywhere else
 * they render exactly as before. It also reads the cookie, so the rail is
 * drawn at the reader's width on the first paint.
 */
final class Sidebar extends Component
{
    /** The breakpoints a drawer can sit below: Tailwind's, by name. */
    public const BREAKPOINTS = ['sm', 'md', 'lg', 'xl'];

    /**
     * What the items inside read through `@aware(['dsSidebar'])`.
     *
     * @var array{collapsible: bool, collapsed: bool, expression: string}
     */
    public array $dsSidebar;

    /** Whether the rail starts collapsed, after the cookie. */
    public bool $startsCollapsed;

    public function __construct(
        /** The nav landmark's name. Two navs on a page need two names ("Primary", "Account"). */
        public string $label = 'Primary',
        /** The reader can fold the rail to icons with a toggle at its foot. Needs the script. */
        public bool $collapsible = false,
        /** With `collapsible`: whether it starts folded, when no cookie says otherwise. */
        public bool $collapsed = false,
        /**
         * With `collapsible`: a cookie name. The script writes `collapsed` or
         * `expanded` to it on every toggle and this reads it, so the next
         * page is drawn at the reader's width. Exclude it from Laravel's
         * cookie encryption (see the docs page).
         */
        public ?string $cookie = null,
        /**
         * sm | md | lg | xl: below this breakpoint the sidebar is a drawer
         * opened by a menu button the host puts in its header (any element
         * with `aria-controls` naming the sidebar's id). False: a rail at
         * every width.
         */
        public string|bool|null $drawerBelow = 'lg',
        /** The drawer's name and visible title, which the menu button's words should match. */
        public string $menuLabel = 'Menu',
        /** The collapse toggle's accessible name. */
        public string $collapseLabel = 'Collapse sidebar',
        /** The rail's width, a CSS length. */
        public string $width = '15rem',
        /** The collapsed rail's width, a CSS length: room for a 2rem item and its padding. */
        public string $railWidth = '3.5rem',
    ) {
        if ($drawerBelow !== false && $drawerBelow !== null && ! in_array($drawerBelow, self::BREAKPOINTS, true)) {
            throw new InvalidArgumentException(
                'ds::sidebar `drawerBelow` is one of '.implode(', ', self::BREAKPOINTS).", or false for a rail at every width; got [{$drawerBelow}]."
            );
        }
        $this->drawerBelow = $drawerBelow ?: false;

        // Written into a style attribute, so only a plain length gets there.
        foreach (['width' => $width, 'railWidth' => $railWidth] as $prop => $value) {
            if (! preg_match('/^\d+(\.\d+)?(rem|px|em|ch|vw)$/', $value)) {
                throw new InvalidArgumentException("ds::sidebar `{$prop}` is a CSS length such as 15rem; got [{$value}].");
            }
        }

        $stored = $collapsible && $cookie !== null ? rescue(fn () => request()->cookie($cookie), null, false) : null;
        $this->startsCollapsed = $collapsible && match ($stored) {
            'collapsed' => true,
            'expanded' => false,
            default => $collapsed,
        };

        $this->dsSidebar = [
            'collapsible' => $collapsible,
            'collapsed' => $this->startsCollapsed,
            'expression' => 'collapsed',
        ];
    }

    public function render(): View
    {
        return view('ds::components.sidebar');
    }
}
