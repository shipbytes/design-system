<?php

$home = require __DIR__.'/../app-shell-sidebar/home.php';

$open = [['click', 'a[aria-keyshortcuts]']];

// See tests/Blocks.php for what each key means. Shown in the sidebar shell,
// whose layout holds the palette; `recentIssues` is what the layout's view
// composer adds for it.
return [
    'title' => 'Command palette',
    'page' => true,
    'view' => 'home',
    'files' => ['config/commands.php', 'components.command-menu'],
    'with' => ['app-shell-sidebar'],
    'route' => 'home',
    'width' => 1280,
    'share' => [
        'recentIssues' => [
            ['key' => 'HBR-142', 'title' => 'Boarding pass QR code does not scan on older Android phones', 'project' => 'Harbour app'],
            ['key' => 'TTS-58', 'title' => 'Winter timetable import skips bank holidays', 'project' => 'Timetable sync'],
            ['key' => 'HBR-131', 'title' => 'Seat map shows the old car deck layout', 'project' => 'Harbour app'],
        ],
    ],
    'routes' => [
        'settings.members' => 'GET settings/members',
    ],
    'states' => [
        'open' => ['data' => $home, 'steps' => $open],
        'typed' => ['data' => $home, 'steps' => [...$open, ['fill', '[data-ds-command-input]', 'harb']]],
        'empty' => ['data' => $home, 'steps' => [...$open, ['fill', '[data-ds-command-input]', 'lifejackets']]],
        // The recent issues not fetched yet: the spinner, and the list busy.
        'loading' => ['data' => $home, 'share' => ['recentIssues' => null], 'steps' => $open],
    ],
    'shot' => 'open',
    'extra' => ['typed', 'empty', 'loading'],
];
