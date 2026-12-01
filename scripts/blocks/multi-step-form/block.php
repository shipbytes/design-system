<?php

$draft = [
    'name' => 'Harbour app',
    'key' => 'HBR',
    'description' => 'The booking app for Tidewater Ferries: timetables, tickets and boarding passes.',
    'visibility' => 'private',
    'invites' => ['ines.duarte@example.com', 'olu.adeyemi@example.com', 'kai.lindqvist@example.com'],
    'role' => 'editor',
    'plan' => 'team',
    'period' => 'yearly',
    'billing_email' => 'accounts@example.com',
];

// See tests/Blocks.php for what each key means.
return [
    'title' => 'Multi-step form',
    'page' => true,
    'view' => 'projects.create',
    'files' => ['projects.create', 'projects.steps.details', 'projects.steps.team', 'projects.steps.billing', 'projects.steps.review'],
    'routes' => [
        'projects.index' => 'GET projects',
        'projects.create' => 'GET projects/new/{step?}',
        'projects.create.store' => 'POST projects/new/{step}',
        'projects.show' => 'GET projects/{project}',
    ],
    'states' => [
        'details' => ['data' => ['step' => 'details', 'draft' => []]],
        'details-errors' => [
            'data' => ['step' => 'details', 'draft' => []],
            'old' => ['name' => 'Harbour app', 'key' => 'harbour', 'description' => '', 'visibility' => null],
            'errors' => [
                'key' => 'Use two to five capital letters, like HBR.',
                'visibility' => 'Choose who can see the project.',
            ],
        ],
        'team' => ['data' => ['step' => 'team', 'draft' => $draft], 'session' => ['step-moved' => true]],
        'team-errors' => [
            'data' => ['step' => 'team', 'draft' => $draft],
            'old' => ['invites' => "ines.duarte@example.com\nolu.adeyemi@example", 'role' => 'editor'],
            'errors' => ['invites' => 'olu.adeyemi@example is not an email address. Check line 2.'],
        ],
        'billing' => ['data' => ['step' => 'billing', 'draft' => $draft], 'session' => ['step-moved' => true]],
        'review' => ['data' => ['step' => 'review', 'draft' => $draft], 'session' => ['step-moved' => true]],
        'done' => ['data' => ['step' => 'done', 'draft' => [], 'project' => ['name' => 'Harbour app', 'key' => 'HBR', 'invited' => 3]]],
    ],
    'shot' => 'billing',
    'extra' => ['details-errors', 'review', 'done'],
];
