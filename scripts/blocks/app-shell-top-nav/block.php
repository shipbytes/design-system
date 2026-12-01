<?php

$page = [
    'project' => [
        'key' => 'HBR',
        'name' => 'Harbour app',
        'description' => 'The booking app for Tidewater Ferries: timetables, tickets and boarding passes.',
        'open' => 23,
    ],
    'issues' => [
        ['key' => 'HBR-142', 'title' => 'Boarding pass QR code does not scan on older Android phones', 'status' => 'In progress', 'tone' => 'accent'],
        ['key' => 'HBR-139', 'title' => 'Refund button stays disabled after a sailing is cancelled', 'status' => 'In review', 'tone' => 'warning'],
        ['key' => 'HBR-131', 'title' => 'Seat map shows the old car deck layout', 'status' => 'To do', 'tone' => 'neutral'],
        ['key' => 'HBR-127', 'title' => 'Push reminder arrives after the gate has closed', 'status' => 'To do', 'tone' => 'neutral'],
    ],
];

// See tests/Blocks.php for what each key means. The same view composer as
// the sidebar shell (its `share`, through `with`), and the same palette and
// bell; this block's own layout wins the name.
return [
    'title' => 'App shell with top nav',
    'page' => true,
    'view' => 'projects.show',
    'files' => ['components.layouts.app', 'projects.show'],
    'with' => ['command-palette', 'notification-center'],
    'route' => ['projects.show', 'HBR'],
    'width' => 1280,
    'routes' => [
        'projects.board' => 'GET projects/{project}/board',
        'projects.cycles' => 'GET projects/{project}/cycles',
        'projects.settings' => 'GET projects/{project}/settings',
    ],
    'states' => [
        'project' => ['data' => $page],
        'menu' => ['data' => $page, 'steps' => [['click', 'header[data-ds-menu] button[aria-haspopup="dialog"]']]],
    ],
    'shot' => 'project',
    'phoneExtra' => ['menu'],
];
