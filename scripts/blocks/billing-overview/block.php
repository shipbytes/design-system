<?php

use Illuminate\Pagination\LengthAwarePaginator;

$invoice = fn (string $number, string $date, int $total, string $status = 'paid') => ['id' => 'in_'.strtolower(str_replace('-', '', $number)), 'number' => $number, 'date' => $date, 'total' => $total, 'status' => $status];

// A year of monthly invoices, newest first: 24 seats at £12, fewer before
// the team grew in May.
$invoices = [
    $invoice('PW-0142', '2026-12-01', 28800),
    $invoice('PW-0131', '2026-11-01', 28800),
    $invoice('PW-0120', '2026-10-01', 27600),
    $invoice('PW-0108', '2026-09-01', 27600),
    $invoice('PW-0097', '2026-08-01', 26400),
    $invoice('PW-0086', '2026-07-01', 26400),
    $invoice('PW-0074', '2026-06-01', 24000),
    $invoice('PW-0063', '2026-05-01', 24000),
    $invoice('PW-0052', '2026-04-01', 19200),
    $invoice('PW-0040', '2026-03-01', 19200),
];

$page = fn (array $rows, int $total) => new LengthAwarePaginator($rows, $total, 10, 1, ['path' => 'http://localhost/settings/billing']);

$data = [
    'subscription' => [
        'plan' => 'Team',
        'status' => 'active',
        'price' => 1200,
        'currency' => 'GBP',
        'seats' => 24,
        'renews' => '2027-01-01',
        'ends' => null,
        'trialDaysLeft' => null,
    ],
    'usage' => [
        ['label' => 'Seats', 'used' => 24, 'limit' => 30, 'unit' => 'seats', 'full' => 'Nobody new can be invited until a seat is freed.'],
        ['label' => 'File storage', 'used' => 38.2, 'limit' => 50, 'unit' => 'GB', 'full' => 'Uploads are refused until files are deleted.'],
        ['label' => 'API calls this month', 'used' => 46100, 'limit' => 50000, 'unit' => 'calls', 'full' => 'Calls past the limit are refused until the 1st, so integrations stop working.'],
    ],
    'card' => ['last4' => '4242', 'expires' => '08/2028'],
    'details' => [
        'name' => 'Tidewater Ferries Ltd',
        'address' => ['4 Quay Street', 'Portsmouth PO1 2AB', 'United Kingdom'],
        'email' => 'accounts@tidewater.example',
        'tax' => 'GB 204 7781 36',
    ],
    'invoices' => $page($invoices, 14),
];

$failed = $invoices;
$failed[0]['status'] = 'failed';

// See tests/Blocks.php for what each key means. A settings page: the shell
// and the settings nav come `with` the settings page block.
return [
    'title' => 'Billing overview',
    'page' => true,
    'view' => 'settings.billing',
    'with' => ['settings-page'],
    'route' => 'settings.billing',
    'width' => 1280,
    'routes' => [
        'billing.plans' => 'GET settings/billing/plans',
        'billing.cancel' => 'GET settings/billing/cancel',
        'billing.subscription.destroy' => 'DELETE settings/billing/subscription',
        'billing.subscription.resume' => 'POST settings/billing/subscription/resume',
        'billing.portal' => 'GET settings/billing/portal',
        'billing.card.update' => 'PUT settings/billing/card',
        'billing.details.edit' => 'GET settings/billing/details',
        'billing.invoices.show' => 'GET settings/billing/invoices/{invoice}',
    ],
    'states' => [
        'active' => ['data' => $data],
        'trial' => [
            'data' => [
                ...$data,
                'subscription' => [...$data['subscription'], 'status' => 'trialing', 'renews' => null, 'trialDaysLeft' => 9, 'trialEnds' => '2026-12-10'],
                'usage' => [
                    ['label' => 'Seats', 'used' => 6, 'limit' => 30, 'unit' => 'seats', 'full' => ''],
                    ['label' => 'File storage', 'used' => 1.4, 'limit' => 50, 'unit' => 'GB', 'full' => ''],
                    ['label' => 'API calls this month', 'used' => 820, 'limit' => 50000, 'unit' => 'calls', 'full' => ''],
                ],
                'card' => null,
                'invoices' => $page([], 0),
            ],
        ],
        'past-due' => [
            'data' => [
                ...$data,
                'subscription' => [...$data['subscription'], 'status' => 'past_due', 'retryBy' => '2026-12-08'],
                'invoices' => $page($failed, 14),
            ],
        ],
        'cancelled' => [
            'data' => [
                ...$data,
                'subscription' => [...$data['subscription'], 'renews' => null, 'ends' => '2027-01-01'],
            ],
        ],
        'update-card' => [
            'data' => $data,
            'steps' => [['click', 'a:has-text("Update card")']],
        ],
    ],
    'shot' => 'active',
    'extra' => ['trial', 'past-due', 'cancelled', 'update-card'],
];
