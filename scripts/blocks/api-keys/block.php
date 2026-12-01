<?php

$key = fn (int $id, string $name, string $hint, array $scopes, string $created, ?string $used, ?string $expires, string $status = 'active') => compact('id', 'name', 'hint', 'scopes', 'created', 'used', 'expires', 'status');

$keys = [
    $key(42, 'Deploy bot', 'a3f9', ['issues:read', 'issues:write'], '3 Sep 2026', '4 minutes ago', '3 Mar 2027'),
    $key(37, 'Timetable sync', '71c0', ['projects:read', 'issues:read'], '12 Jun 2026', 'Yesterday', null),
    $key(29, 'Kiosk import', '0be4', ['issues:write'], '2 Jan 2026', '1 Jul 2026', '2 Jul 2026', 'expired'),
    $key(18, 'Spreadsheet export', 'd52e', ['issues:read', 'members:read'], '9 Nov 2025', '13 Aug 2026', null, 'revoked'),
];

$counts = ['all' => 4, 'active' => 2, 'expired' => 1, 'revoked' => 1];
$data = ['keys' => $keys, 'status' => 'all', 'counts' => $counts];
$open = [['click', 'button:has-text("Create key")']];

// See tests/Blocks.php for what each key means. A settings page: the shell
// and the settings nav come `with` the settings page block.
return [
    'title' => 'API keys',
    'page' => true,
    'view' => 'settings.api-keys',
    'with' => ['settings-page'],
    'route' => 'settings.api-keys',
    'width' => 1280,
    'routes' => [
        'api-keys.store' => 'POST settings/api-keys',
        'api-keys.destroy' => 'DELETE settings/api-keys/{key}',
    ],
    'states' => [
        'keys' => ['data' => $data],
        'created' => [
            'data' => $data,
            'session' => ['newKey' => ['name' => 'Deploy bot', 'token' => '42|pw_live_Hk3w9TqLm2ZxV8nR4cYb7uJp1sDfG6eQaW0tKiN5a3f9']],
        ],
        'create' => [
            'data' => $data,
            'steps' => [...$open, ['fill', 'input[name="name"]', 'Harbour display boards'], ['click', 'input[value="projects:read"]']],
        ],
        'create-errors' => [
            'data' => $data,
            'old' => ['name' => '', 'expires' => '90'],
            'bags' => ['createKey' => ['name' => ['Give the key a name, so you know what uses it.'], 'scopes' => ['Choose at least one thing the key may do.']]],
        ],
        'active' => [
            'route' => ['settings.api-keys', ['status' => 'active']],
            'data' => [...$data, 'status' => 'active', 'keys' => array_slice($keys, 0, 2)],
        ],
        'empty' => [
            'data' => ['keys' => [], 'status' => 'all', 'counts' => ['all' => 0, 'active' => 0, 'expired' => 0, 'revoked' => 0]],
        ],
    ],
    'shot' => 'keys',
    'extra' => ['created', 'create-errors', 'empty'],
];
