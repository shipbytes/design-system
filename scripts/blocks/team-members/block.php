<?php

use Illuminate\Pagination\LengthAwarePaginator;

$member = fn (int $id, string $name, string $email, string $role, string $active, string $status = 'active') => compact('id', 'name', 'email', 'role', 'active', 'status');

$members = [
    $member(7, 'Mara Okafor', 'mara@tidewater.example', 'owner', 'Now'),
    $member(12, 'Ines Duarte', 'ines@tidewater.example', 'admin', '12 minutes ago'),
    $member(15, 'Olu Adeyemi', 'olu@tidewater.example', 'editor', '2 hours ago'),
    $member(18, 'Kai Lindqvist', 'kai@tidewater.example', 'editor', 'Yesterday'),
    $member(21, 'Priya Raman', 'priya@tidewater.example', 'editor', 'Yesterday'),
    $member(22, 'Freya MacLeod', 'freya@tidewater.example', 'admin', '3 days ago'),
    $member(26, 'Tomás Ferreira', 'tomas@tidewater.example', 'viewer', 'Last week'),
    $member(30, 'Hana Sato', 'hana@tidewater.example', 'editor', '2 weeks ago'),
    $member(31, 'Yusuf Demir', 'yusuf@tidewater.example', 'viewer', 'Never'),
    $member(34, 'Bram de Wit', 'bram@tidewater.example', 'viewer', '4 months ago', 'deactivated'),
];

$invitations = [
    ['id' => 81, 'email' => 'aoife@tidewater.example', 'role' => 'editor', 'sent' => '2 days ago'],
    ['id' => 84, 'email' => 'dispatch@islandlines.example', 'role' => 'viewer', 'sent' => 'Expired 1 day ago', 'expired' => true],
];

$page = fn (array $rows, int $total) => new LengthAwarePaginator($rows, $total, 10, 1, ['path' => 'http://localhost/settings/members']);

$data = [
    'members' => $page($members, 22),
    'invitations' => $invitations,
    'seats' => ['used' => 24, 'limit' => 30],
    'filters' => ['q' => '', 'role' => ''],
];

// See tests/Blocks.php for what each key means. A settings page: the shell
// and the settings nav come `with` the settings page block.
return [
    'title' => 'Team members',
    'page' => true,
    'view' => 'settings.members',
    'with' => ['settings-page'],
    'route' => 'settings.members',
    'width' => 1280,
    'routes' => [
        'invitations.store' => 'POST settings/invitations',
        'invitations.resend' => 'POST settings/invitations/{invitation}/resend',
        'invitations.destroy' => 'DELETE settings/invitations/{invitation}',
        'members.update' => 'PUT settings/members',
        'members.show' => 'GET settings/members/{member}',
        'members.destroy' => 'DELETE settings/members/{member}',
        'ownership.edit' => 'GET settings/ownership',
        'billing.plans' => 'GET settings/billing/plans',
    ],
    'states' => [
        'members' => ['data' => $data],
        'remove' => [
            'data' => $data,
            'steps' => [
                ['click', 'button[aria-label="Actions for Kai Lindqvist"]'],
                ['click', '[role="menuitem"]:has-text("Remove from workspace")'],
            ],
        ],
        'invite-errors' => [
            'data' => $data,
            'old' => ['emails' => ['aoife.byrne@tidewater.example', 'olu@example'], 'role' => 'editor'],
            'bags' => ['invite' => ['emails' => ['olu@example is not an email address.']]],
        ],
        'full' => [
            'data' => [...$data, 'seats' => ['used' => 30, 'limit' => 30], 'invitations' => [$invitations[0]], 'members' => $page($members, 29)],
        ],
        'no-match' => [
            'route' => ['settings.members', ['q' => 'ines', 'role' => 'viewer']],
            'data' => [...$data, 'members' => $page([], 0), 'filters' => ['q' => 'ines', 'role' => 'viewer']],
        ],
    ],
    'shot' => 'members',
    'extra' => ['remove', 'invite-errors', 'full', 'no-match'],
];
