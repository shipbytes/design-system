<?php

$workspace = [
    'name' => 'Tidewater Ferries',
    'slug' => 'tidewater',
    'logo' => null,
    'timezone' => 'Europe/London',
    'public_links' => true,
    'members_invite' => false,
    'digest' => true,
    'theme' => 'system',
    'week_start' => 'monday',
    // event => the channels on by default
    'notify' => [
        'assigned' => ['email', 'push', 'app'],
        'mentioned' => ['email', 'push', 'app'],
        'comment' => ['app'],
        'status' => ['app'],
        'cycle' => ['email'],
    ],
];

$deleteButton = [['click', 'button[aria-haspopup="dialog"]:has-text("Delete workspace")']];

// See tests/Blocks.php for what each key means. The page sits in the sidebar
// shell; the settings nav it draws is used by the team members, roles and
// API keys blocks too, which take this block `with`.
return [
    'title' => 'Settings page',
    'page' => true,
    'view' => 'settings.workspace',
    'files' => ['settings.workspace', 'components.settings.notification-matrix', 'components.settings.nav'],
    'with' => ['app-shell-sidebar'],
    'route' => 'settings.workspace',
    'width' => 1280,
    'routes' => [
        'settings.members' => 'GET settings/members',
        'settings.roles' => 'GET settings/roles',
        'settings.api-keys' => 'GET settings/api-keys',
        'settings.billing' => 'GET settings/billing',
        'settings.billing' => 'GET settings/billing',
        'settings.general.update' => 'PUT settings/workspace',
        'settings.preferences.update' => 'PUT settings/workspace/preferences',
        'settings.notification-defaults.update' => 'PUT settings/workspace/notifications',
        'workspace.destroy' => 'DELETE settings/workspace',
    ],
    'states' => [
        'workspace' => ['data' => ['workspace' => $workspace]],
        'changed' => [
            'data' => ['workspace' => $workspace],
            'steps' => [['fill', 'input[name="name"]', 'Tidewater Ferries Ltd']],
        ],
        'errors' => [
            'data' => ['workspace' => $workspace],
            'old' => ['name' => '', 'slug' => 'Tidewater Ferries', 'timezone' => 'Europe/London'],
            'bags' => ['general' => [
                'name' => ['Give the workspace a name.'],
                'slug' => ['Use lower-case letters, numbers and dashes, like tidewater-ferries.'],
            ]],
        ],
        'saved' => [
            'data' => ['workspace' => $workspace],
            'session' => ['status' => 'Preferences saved.'],
        ],
        'delete' => [
            'data' => ['workspace' => $workspace],
            'steps' => [...$deleteButton, ['fill', 'input[name="confirm"]', 'tidewater']],
        ],
    ],
    'shot' => 'workspace',
    'extra' => ['changed', 'errors', 'saved', 'delete'],
];
