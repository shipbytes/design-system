<?php

// See tests/Blocks.php for what each key means.
return [
    'title' => 'Every input type',
    'page' => true,
    'view' => 'examples.every-input',
    'files' => [
        'examples.every-input',
        'examples.every-input.text',
        'examples.every-input.choices',
        'examples.every-input.lists',
        'examples.every-input.numbers',
        'examples.every-input.contact',
        'examples.every-input.dates',
        'examples.every-input.files',
        'examples.every-input.more',
    ],
    'routes' => [
        'home' => 'GET /',
        'projects.index' => 'GET projects',
        'settings' => 'GET settings',
        'examples.every-input' => 'POST examples/every-input',
    ],
    'states' => ['sheet' => []],
    'phone' => false,
];
