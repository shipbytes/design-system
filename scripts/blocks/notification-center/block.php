<?php

use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

$home = require __DIR__.'/../app-shell-sidebar/home.php';

// Relative to now, so the rows read "12 minutes ago" whenever this runs.
$now = CarbonImmutable::now();
$notification = fn (string $id, CarbonImmutable $at, array $data, bool $read = false) => [
    'id' => $id,
    'data' => $data,
    'read_at' => $read ? $now->toIso8601String() : null,
    'created_at' => $at->toIso8601String(),
];

$latest = [
    $notification('9b1c', $now->subMinutes(12), [
        'title' => 'Ines Duarte mentioned you on HBR-142',
        'body' => '“Mara, could you check the code size on the Android build before Thursday?”',
        'icon' => 'chat-bubble-left-ellipsis',
        'tone' => 'accent',
    ]),
    $notification('9b1b', $now->subHours(2), [
        'title' => 'Olu Adeyemi invited you to Timetable sync',
        'body' => 'You would join as an editor.',
        'icon' => 'user-plus',
        'invitation' => 58,
    ]),
    $notification('9b1a', $now->subHours(5), [
        'title' => 'HBR-139 is waiting for your review',
        'body' => 'Refund button stays disabled after a sailing is cancelled.',
        'icon' => 'eye',
        'tone' => 'warning',
    ]),
    $notification('9b19', $now->subDay(), [
        'title' => 'Cycle 14 ends on Friday',
        'body' => 'Six of your issues are still open.',
        'icon' => 'arrow-path',
    ], read: true),
    $notification('9b18', $now->subDays(3), [
        'title' => 'Kai Lindqvist closed TTS-55',
        'body' => 'Ferry times now use the port’s own time zone.',
        'icon' => 'check-circle',
        'tone' => 'success',
    ], read: true),
];

$bell = [['click', 'button[aria-label^="Notifications"]']];

// See tests/Blocks.php for what each key means. The bell sits in the sidebar
// shell's top row; `share` is what the layout's view composer adds for it.
return [
    'title' => 'Notification center',
    'page' => true,
    'view' => 'home',
    'files' => [
        'components.notification-bell',
        'components.notification-panel',
        'components.notification-rows',
        'notifications.index',
    ],
    'with' => ['app-shell-sidebar'],
    'route' => 'home',
    'width' => 1280,
    'share' => [
        'unreadCount' => 3,
        'latestNotifications' => $latest,
    ],
    'routes' => [
        'notifications.index' => 'GET notifications',
        'notifications.show' => 'GET notifications/{notification}',
        'notifications.read-all' => 'POST notifications/read-all',
        'invitations.accept' => 'POST invitations/{invitation}/accept',
        'invitations.decline' => 'POST invitations/{invitation}/decline',
    ],
    'states' => [
        'bell' => ['data' => $home, 'steps' => $bell],
        'bell-empty' => ['data' => $home, 'share' => ['unreadCount' => 0, 'latestNotifications' => []], 'steps' => $bell],
        'page' => [
            'view' => 'notifications.index',
            'route' => 'notifications.index',
            'data' => [
                'notifications' => new LengthAwarePaginator($latest, 46, 20, 1, ['path' => 'http://localhost/notifications']),
                'filter' => 'all',
                'unread' => 3,
            ],
        ],
        'page-unread-empty' => [
            'view' => 'notifications.index',
            'route' => ['notifications.index', ['filter' => 'unread']],
            'share' => ['unreadCount' => 0],
            'data' => [
                'notifications' => new LengthAwarePaginator([], 0, 20, 1, ['path' => 'http://localhost/notifications']),
                'filter' => 'unread',
                'unread' => 0,
            ],
        ],
    ],
    'shot' => 'bell',
    'extra' => ['bell-empty', 'page'],
    'phoneExtra' => ['page'],
];
