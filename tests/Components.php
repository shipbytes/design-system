<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

/**
 * What the package's components are, read from the one place that decides it:
 * the views in resources/views/components. Every list and every count the docs
 * state is checked against this, so none of them is a second source of truth.
 */
final class Components
{
    /**
     * Sub-components, and the parent whose docs page and spec cover them.
     * Written out rather than derived from the name: `tab` belongs to `tabs`
     * and `radio-group` belongs to `radio`, neither of which any suffix rule
     * gets right. A new sub-component with no entry here fails, which is the
     * point.
     */
    public const PARENTS = [
        'accordion-item' => 'accordion',
        'agent-plan-step' => 'agent-plan',
        'agent-timeline-item' => 'agent-timeline',
        'bottom-nav-item' => 'bottom-nav',
        'breadcrumb-item' => 'breadcrumb',
        'checkbox-group' => 'checkbox',
        'checklist-item' => 'checklist',
        'citation' => 'sources',
        'chip' => 'chip-group',
        'command-group' => 'command-palette',
        'command-item' => 'command-palette',
        'dropdown-item' => 'dropdown',
        'file-upload-item' => 'file-upload',
        'filter-chip' => 'filter-bar',
        'notification-group' => 'notification-list',
        'notification-item' => 'notification-list',
        'panel-row' => 'panel',
        'provider-keys' => 'api-key-field',
        'provider-status-item' => 'provider-status',
        'radio-card' => 'radio-cards',
        'radio-group' => 'radio',
        'segment' => 'segmented-control',
        'sheet-item' => 'sheet',
        'source-card' => 'sources',
        'sortable-item' => 'sortable-list',
        'split-pane' => 'split',
        'step' => 'stepper',
        'swipe-action' => 'swipe-actions',
        'tab' => 'tabs',
        'tab-panel' => 'tabs',
        'table-cell' => 'table',
        'table-row' => 'table',
        'timeline-group' => 'timeline',
        'timeline-item' => 'timeline',
        'toast-region' => 'toast',
        'toggle' => 'toggle-group',
        'toolbar-button' => 'toolbar',
        'tool-call-group' => 'tool-call',
        'top-nav-item' => 'top-nav',
        'toolbar-separator' => 'toolbar',
        'tree-item' => 'tree',
    ];

    /** @return list<string> every component view, by its tag name */
    public static function all(): array
    {
        $names = array_map(
            fn (string $path) => basename($path, '.blade.php'),
            glob(__DIR__.'/../resources/views/components/*.blade.php'),
        );
        sort($names);

        return $names;
    }

    /** The number every stated count must equal. */
    public static function count(): int
    {
        return count(self::all());
    }

    /** The component whose page and spec cover this one: itself, or its parent. */
    public static function pageOf(string $component): string
    {
        return self::PARENTS[$component] ?? $component;
    }
}
