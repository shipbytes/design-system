<?php

// November 2026, a day at a time: opened and closed issues, with weekends
// quiet and the release week (16–20 Nov) busy.
$opened = [9, 12, 3, 2, 14, 11, 13, 10, 12, 4, 2, 13, 15, 12, 11, 10, 18, 3, 1, 16, 19, 17, 14, 12, 3, 2, 15, 13, 12, 9];
$closed = [7, 10, 2, 1, 11, 12, 10, 9, 13, 3, 1, 11, 12, 14, 9, 8, 13, 2, 1, 14, 21, 18, 15, 12, 2, 1, 12, 11, 10, 6];
$daily = [];
foreach ($opened as $i => $n) {
    $daily[($i + 1).' Nov'] = ['Opened' => $n, 'Closed' => $closed[$i]];
}

$report = [
    'kpis' => [
        ['label' => 'Issues closed', 'value' => 287, 'delta' => 14, 'previous' => null],
        ['label' => 'Issues opened', 'value' => 312, 'delta' => 8, 'previous' => null],
        // Lower is better: rising "bad" paints its fall as good news.
        ['label' => 'Median time to close', 'value' => '2.4 days', 'delta' => -23, 'rising' => 'bad', 'previous' => 'from 3.1 days'],
        ['label' => 'Active members', 'value' => 23, 'delta' => 0, 'previous' => null],
    ],
    'today' => [
        ['label' => 'Open now', 'value' => 248, 'trend' => [251, 251, 250, 252, 253, 251, 250, 249, 248], 'tone' => 'accent'],
        ['label' => 'Opened today', 'value' => 14, 'trend' => [0, 1, 3, 5, 7, 9, 11, 12, 14], 'tone' => 'neutral'],
        ['label' => 'Closed today', 'value' => 9, 'trend' => [0, 0, 1, 2, 4, 5, 7, 8, 9], 'tone' => 'success'],
        ['label' => 'Waiting for review', 'value' => 12, 'trend' => [15, 15, 14, 13, 13, 12, 12, 12, 12], 'tone' => 'neutral'],
    ],
    'daily' => $daily,
    'byProject' => ['Harbour app' => 118, 'Timetable sync' => 74, 'Ticket kiosk' => 51, 'Crew rota' => 28, 'Website' => 16],
    'byPriority' => ['Urgent' => 9, 'High' => 41, 'Medium' => 96, 'Low' => 70, 'No priority' => 32],
    'flow' => ['Reported' => 312, 'Triaged' => 281, 'Started' => 236, 'Reviewed' => 204, 'Released' => 187],
    'projects' => [
        ['key' => 'HBR', 'name' => 'Harbour app', 'open' => 96, 'closed' => 118, 'median' => '2.1 days', 'trend' => [21, 26, 34, 37]],
        ['key' => 'TTS', 'name' => 'Timetable sync', 'open' => 58, 'closed' => 74, 'median' => '2.9 days', 'trend' => [16, 19, 17, 22]],
        ['key' => 'KSK', 'name' => 'Ticket kiosk', 'open' => 41, 'closed' => 51, 'median' => '1.8 days', 'trend' => [14, 11, 13, 13]],
        ['key' => 'CRW', 'name' => 'Crew rota', 'open' => 33, 'closed' => 28, 'median' => '4.0 days', 'trend' => [9, 7, 6, 6]],
        ['key' => 'WEB', 'name' => 'Website', 'open' => 20, 'closed' => 16, 'median' => '3.2 days', 'trend' => [3, 5, 4, 4]],
    ],
    'activity' => [
        ['who' => 'Ines Duarte', 'what' => 'closed HBR-139, Refund button stays disabled after a sailing is cancelled', 'issue' => 'HBR-139', 'time' => '12 minutes ago', 'at' => '2026-11-30T16:48:00Z', 'tone' => 'success'],
        ['who' => 'Kai Lindqvist', 'what' => 'moved HBR-147 to In review', 'issue' => 'HBR-147', 'time' => '40 minutes ago', 'at' => '2026-11-30T16:20:00Z', 'tone' => 'neutral'],
        ['who' => 'Mara Okafor', 'what' => 'raised HBR-142 to Urgent', 'issue' => 'HBR-142', 'time' => '1 hour ago', 'at' => '2026-11-30T15:58:00Z', 'tone' => 'danger'],
        ['who' => 'Priya Raman', 'what' => 'opened TTS-61, Winter timetable skips the 07:15 sailing', 'issue' => 'TTS-61', 'time' => '3 hours ago', 'at' => '2026-11-30T14:02:00Z', 'tone' => 'neutral'],
        ['who' => 'Olu Adeyemi', 'what' => 'released Harbour app 4.12 with 9 fixes', 'issue' => null, 'time' => 'This morning', 'at' => '2026-11-30T09:30:00Z', 'tone' => 'accent'],
    ],
    'goals' => [
        'cycle' => 'Cycle 24',
        'progress' => [
            ['label' => 'Bugs closed', 'value' => 31, 'max' => 40],
            ['label' => 'Accessibility fixes shipped', 'value' => 9, 'max' => 12],
        ],
        'rings' => [
            ['label' => 'Closed', 'value' => 42, 'max' => 50],
            ['label' => 'Reviewed', 'value' => 30, 'max' => 40],
            ['label' => 'Triaged', 'value' => 55, 'max' => 60],
        ],
        'answered' => 92,
    ],
    'partial' => 'Today, 30 November, is still under way: its figures update every 15 minutes.',
];

$empty = [
    ...$report,
    'kpis' => [
        ['label' => 'Issues closed', 'value' => 0, 'delta' => null, 'previous' => null],
        ['label' => 'Issues opened', 'value' => 0, 'delta' => null, 'previous' => null],
        ['label' => 'Median time to close', 'value' => '—', 'delta' => null, 'previous' => null],
        ['label' => 'Active members', 'value' => 0, 'delta' => null, 'previous' => null],
    ],
    'daily' => [],
    'byProject' => [],
    'byPriority' => [],
    'flow' => [],
    'projects' => [],
    'activity' => [],
    'partial' => null,
];

$period = ['from' => '2026-11-01', 'to' => '2026-11-30', 'previous' => '2–31 October'];

// See tests/Blocks.php for what each key means. The Reports page of the
// sidebar shell.
return [
    'title' => 'Metrics dashboard',
    'page' => true,
    'view' => 'reports.index',
    'with' => ['app-shell-sidebar'],
    'route' => 'reports.index',
    'width' => 1280,
    'routes' => [
        'reports.projects.show' => 'GET reports/projects/{project}',
    ],
    'states' => [
        'dashboard' => ['data' => ['period' => $period, 'compare' => true, 'report' => $report]],
        'loading' => ['data' => ['period' => $period, 'compare' => true, 'report' => null]],
        'empty' => [
            'route' => ['reports.index', ['period_start' => '2025-12-24', 'period_end' => '2025-12-26']],
            'data' => ['period' => ['from' => '2025-12-24', 'to' => '2025-12-26', 'previous' => '21–23 December'], 'compare' => false, 'report' => $empty],
        ],
        'no-compare' => ['data' => ['period' => $period, 'compare' => false, 'report' => $report]],
    ],
    'shot' => 'dashboard',
    'extra' => ['loading', 'empty'],
];
