<?php

use Illuminate\Pagination\LengthAwarePaginator;

$issue = fn (int $id, string $key, string $title, string $status, string $priority, ?string $assignee, string $updated) => compact('id', 'key', 'title', 'status', 'priority', 'assignee', 'updated');

$issues = [
    $issue(142, 'HBR-142', 'Boarding pass QR code does not scan on older Android phones', 'in_progress', 'urgent', 'Mara Okafor', '2026-11-30'),
    $issue(139, 'HBR-139', 'Refund button stays disabled after a sailing is cancelled', 'in_review', 'high', 'Ines Duarte', '2026-11-30'),
    $issue(151, 'HBR-151', 'Vehicle bookings show the car deck as full when it is not', 'todo', 'high', null, '2026-11-29'),
    $issue(147, 'HBR-147', 'Push reminder arrives after the gate has closed', 'in_progress', 'medium', 'Kai Lindqvist', '2026-11-28'),
    $issue(133, 'HBR-133', 'Saved passengers lose their concession type on update', 'todo', 'medium', 'Olu Adeyemi', '2026-11-27'),
    $issue(149, 'HBR-149', 'Timetable screen reads departures in the wrong order to VoiceOver', 'in_review', 'high', 'Priya Raman', '2026-11-26'),
    $issue(128, 'HBR-128', 'Dark theme: seat map labels unreadable on the upper deck', 'done', 'low', 'Hana Sato', '2026-11-25'),
    $issue(144, 'HBR-144', 'Pet ticket price missing from the booking summary', 'todo', 'low', null, '2026-11-24'),
    $issue(120, 'HBR-120', 'Weather delay banner does not clear after the sailing leaves', 'done', 'medium', 'Freya MacLeod', '2026-11-22'),
    $issue(137, 'HBR-137', 'Season ticket renewal email links to the old site', 'done', 'low', 'Tomás Ferreira', '2026-11-21'),
];

$page = fn (array $rows, int $total, int $perPage = 10) => new LengthAwarePaginator($rows, $total, $perPage, 1, ['path' => 'http://localhost/projects/HBR/issues']);

$filters = ['q' => '', 'status' => '', 'assignee' => '', 'updated' => [null, null], 'per_page' => 10];
$counts = ['' => 248, 'todo' => 64, 'in_progress' => 31, 'in_review' => 12, 'done' => 141];

$data = [
    'project' => ['key' => 'HBR', 'name' => 'Harbour app'],
    'issues' => $page($issues, 248),
    'counts' => $counts,
    'filters' => $filters,
    'sort' => 'updated',
    'direction' => 'desc',
    'people' => ['Mara Okafor', 'Ines Duarte', 'Olu Adeyemi', 'Kai Lindqvist', 'Priya Raman', 'Hana Sato', 'Freya MacLeod', 'Tomás Ferreira'],
    'error' => null,
];

$route = fn (array $query = []) => ['projects.issues', ['HBR', ...$query]];

$narrowed = ['q' => 'wifi', 'status' => 'in_review', 'assignee' => '', 'updated' => ['2026-11-01', '2026-11-30'], 'per_page' => 10];

// See tests/Blocks.php for what each key means. A list page in the sidebar
// shell: the Harbour app project's issues.
return [
    'title' => 'Data table page',
    'page' => true,
    'view' => 'issues.index',
    'with' => ['app-shell-sidebar'],
    'route' => $route(),
    'width' => 1280,
    'routes' => [
        'projects.issues' => 'GET projects/{project}/issues',
        'projects.issues.export' => 'GET projects/{project}/issues/export',
        'projects.issues.import' => 'GET projects/{project}/issues/import',
        'issues.edit' => 'GET issues/{issue}/edit',
        'issues.archive' => 'POST issues/{issue}/archive',
        'issues.bulk.archive' => 'POST projects/{project}/issues/archive',
        'issues.bulk.destroy' => 'POST projects/{project}/issues/delete',
    ],
    'states' => [
        'list' => ['data' => $data],
        'selected' => [
            'data' => $data,
            'steps' => [
                ['click', 'input[name="selected[]"][value="151"]'],
                ['click', 'input[name="selected[]"][value="144"]'],
                ['click', 'button:has-text("Delete")'],
            ],
        ],
        'no-results' => [
            'route' => $route(['q' => 'wifi', 'status' => 'in_review', 'updated_start' => '2026-11-01', 'updated_end' => '2026-11-30']),
            'data' => [...$data, 'issues' => $page([], 0), 'filters' => $narrowed, 'counts' => [...$counts, 'in_review' => 0]],
        ],
        'loading' => ['data' => [...$data, 'issues' => null]],
        'empty' => ['data' => [...$data, 'issues' => $page([], 0), 'counts' => array_map(fn () => 0, $counts)]],
        'error' => ['data' => [...$data, 'issues' => null, 'error' => 'The search service did not answer in time.']],
        // Without the script, Delete posts with no confirmation and the
        // controller sends the page back to ask.
        'confirm-delete' => [
            'data' => $data,
            'old' => ['selected' => ['151', '144']],
            'session' => ['confirmDelete' => 2],
        ],
    ],
    'shot' => 'list',
    'extra' => ['selected', 'no-results', 'loading'],
];
