<?php

use Illuminate\Auth\GenericUser;

$home = require __DIR__.'/home.php';

// See tests/Blocks.php for what each key means. `share` is what the app's
// view composer hands the layout (see the docs page); the command palette
// and the notification bell, which the layout uses, bring their own.
return [
    'title' => 'App shell with sidebar',
    'page' => true,
    'view' => 'home',
    'files' => ['components.layouts.app', 'components.app.sidebar', 'home'],
    'with' => ['command-palette', 'notification-center'],
    'route' => 'home',
    'width' => 1280,
    'share' => [
        'user' => new GenericUser(['id' => 7, 'name' => 'Mara Okafor', 'email' => 'mara@tidewater.example', 'current_team_id' => 1]),
        'teams' => [
            ['id' => 1, 'name' => 'Tidewater Ferries', 'meta' => 'Team plan'],
            ['id' => 2, 'name' => 'Island Lines', 'meta' => 'Starter plan'],
            ['id' => 3, 'name' => 'Mara’s sandbox', 'meta' => 'Free'],
        ],
        'projects' => [
            ['key' => 'HBR', 'name' => 'Harbour app'],
            ['key' => 'TTS', 'name' => 'Timetable sync'],
            ['key' => 'KSK', 'name' => 'Ticket kiosk'],
        ],
        'inboxCount' => 4,
    ],
    'routes' => [
        'home' => 'GET /',
        'inbox' => 'GET inbox',
        'issues.mine' => 'GET my-issues',
        'issues.create' => 'GET issues/new',
        'issues.show' => 'GET issues/{issue}',
        'projects.index' => 'GET projects',
        'projects.show' => 'GET projects/{project}',
        'cycles.index' => 'GET cycles',
        'reports.index' => 'GET reports',
        'settings.workspace' => 'GET settings/workspace',
        'settings.profile' => 'GET settings/profile',
        'settings.notifications' => 'GET settings/notifications',
        'teams.create' => 'GET teams/new',
        'current-team.update' => 'PUT current-team',
        'search' => 'GET search',
        'help' => 'GET help',
        'logout' => 'POST logout',
    ],
    'states' => [
        'home' => ['data' => $home],
        'collapsed' => ['data' => $home, 'cookies' => ['sidebar' => 'collapsed']],
        'menu' => ['data' => $home, 'steps' => [['click', 'button[aria-label="Menu"]']]],
    ],
    'shot' => 'home',
    'extra' => ['collapsed'],
    'phoneExtra' => ['menu'],
];
