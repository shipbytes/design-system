<?php

$issues = (require __DIR__.'/../app-shell-sidebar/home.php')['assigned'];

$issue = [
    'key' => 'HBR-142',
    'title' => 'Boarding pass QR code does not scan on older Android phones',
    'project' => ['key' => 'HBR', 'name' => 'Harbour app'],
    'status' => 'In progress',
    'tone' => 'accent',
    'author' => 'Ines Duarte',
    'opened' => '18 November',
    'assignees' => [['name' => 'Mara Okafor'], ['name' => 'Kai Lindqvist']],
    'comments' => 12,
    'links' => 2,
    'description' => [
        'Gate staff at Quay Street report that boarding passes saved on phones running Android 9 and older do not scan. The code shows, but the reader beeps twice and rejects it.',
        'The code is drawn at 160 pixels on those phones, under the 200 the gate readers need. Newer phones draw it at 320.',
    ],
];

// See tests/Blocks.php for what each key means. Three pages, each in the
// sidebar shell, as a host would draw them.
return [
    'title' => 'Page header',
    'page' => true,
    'view' => 'issues.index',
    'files' => ['issues.index', 'issues.show', 'settings.workspace'],
    'with' => ['app-shell-sidebar'],
    'width' => 1280,
    'routes' => [
        'issues.export' => 'GET issues/export',
        'issues.import' => 'GET issues/import',
        'views.index' => 'GET views',
        'issues.edit' => 'GET issues/{issue}/edit',
        'issues.move' => 'GET issues/{issue}/move',
        'issues.delete' => 'GET issues/{issue}/delete',
        'issues.activity' => 'GET issues/{issue}/activity',
        'issues.links' => 'GET issues/{issue}/links',
        'issues.close' => 'POST issues/{issue}/close',
        'settings.workspace.update' => 'PUT settings/workspace',
    ],
    'states' => [
        'list' => ['route' => 'issues.mine', 'data' => ['issues' => $issues]],
        'detail' => ['view' => 'issues.show', 'route' => ['issues.show', 'HBR-142'], 'data' => ['issue' => $issue]],
        'settings' => [
            'view' => 'settings.workspace',
            'route' => 'settings.workspace',
            'data' => ['workspace' => ['name' => 'Tidewater Ferries', 'slug' => 'tidewater', 'timezone' => 'Europe/London']],
        ],
    ],
    'shot' => 'list',
    'extra' => ['detail', 'settings'],
    'phoneExtra' => ['detail'],
];
