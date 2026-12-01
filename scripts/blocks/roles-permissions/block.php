<?php

$roles = [
    'owner' => ['name' => 'Owner', 'plural' => 'Owners', 'description' => 'Everything, always. One per workspace.', 'members' => 1, 'custom' => false],
    'admin' => ['name' => 'Admin', 'plural' => 'Admins', 'description' => 'Runs the workspace: people, settings and billing.', 'members' => 2, 'custom' => false],
    'editor' => ['name' => 'Editor', 'plural' => 'Editors', 'description' => 'Works on projects and issues.', 'members' => 12, 'custom' => false],
    'viewer' => ['name' => 'Viewer', 'plural' => 'Viewers', 'description' => 'Reads and comments.', 'members' => 6, 'custom' => false],
    'dispatcher' => ['name' => 'Dispatcher', 'plural' => 'Dispatchers', 'description' => 'Assigns and closes issues at the quay.', 'members' => 1, 'custom' => true],
];

// area => permission => [row header, the words after "Editors can"]
$permissions = [
    'Projects' => [
        'projects.view' => ['See projects', 'see projects'],
        'projects.create' => ['Create projects', 'create projects'],
        'projects.edit' => ['Edit projects', 'edit projects'],
        'projects.delete' => ['Delete projects', 'delete projects'],
    ],
    'Issues' => [
        'issues.create' => ['Open issues', 'open issues'],
        'issues.assign' => ['Assign issues', 'assign issues'],
        'issues.close' => ['Close issues', 'close issues'],
        'issues.delete' => ['Delete issues', 'delete issues'],
    ],
    'Members' => [
        'members.invite' => ['Invite people', 'invite people'],
        'members.roles' => ['Change roles', 'change roles'],
        'members.remove' => ['Remove members', 'remove members'],
    ],
    'Billing' => [
        'billing.view' => ['See invoices', 'see invoices'],
        'billing.manage' => ['Change the plan', 'change the plan'],
    ],
];

$every = array_merge(...array_map('array_keys', array_values($permissions)));

$grants = [
    'admin' => array_values(array_diff($every, ['billing.manage'])),
    'editor' => ['projects.view', 'projects.create', 'projects.edit', 'issues.create', 'issues.assign', 'issues.close'],
    'viewer' => ['projects.view', 'issues.create'],
    'dispatcher' => ['projects.view', 'issues.assign', 'issues.close'],
];

$data = compact('roles', 'permissions', 'grants');

// See tests/Blocks.php for what each key means. A settings page: the shell
// and the settings nav come `with` the settings page block.
return [
    'title' => 'Roles and permissions',
    'page' => true,
    'view' => 'settings.roles',
    'files' => ['settings.roles', 'components.roles.matrix'],
    'with' => ['settings-page'],
    'route' => 'settings.roles',
    'width' => 1280,
    'routes' => [
        'roles.store' => 'POST settings/roles',
        'roles.destroy' => 'DELETE settings/roles/{role}',
        'permissions.update' => 'PUT settings/permissions',
    ],
    'states' => [
        'roles' => ['data' => $data],
        'changed' => [
            'data' => $data,
            'steps' => [['click', '[data-group-all][data-role="viewer"]']],
        ],
        'create' => [
            'data' => $data,
            'steps' => [['click', 'button:has-text("Create role")'], ['fill', 'input[name="name"]', 'Harbour master']],
        ],
        'create-errors' => [
            'data' => $data,
            'old' => ['name' => 'Editor', 'description' => '', 'copy_from' => 'editor'],
            'bags' => ['createRole' => ['name' => ['There is already a role called Editor.']]],
        ],
    ],
    'shot' => 'roles',
    'extra' => ['changed', 'create-errors'],
];
