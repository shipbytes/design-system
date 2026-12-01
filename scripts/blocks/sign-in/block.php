<?php

// See tests/Blocks.php for what each key means.
return [
    'title' => 'Sign in',
    'page' => true,
    'view' => 'auth.sign-in',
    'routes' => [
        'sign-in' => 'GET sign-in',
        'sign-in.send' => 'POST sign-in',
        'sign-in.code' => 'GET sign-in/code',
        'sign-in.verify' => 'POST sign-in/code',
        'sign-in.resend' => 'POST sign-in/code/resend',
        'sign-up' => 'sign-up',
        'terms' => 'terms',
        'privacy' => 'privacy',
    ],
    'states' => [
        'email' => [],
        'email-invalid' => [
            'old' => ['email' => 'mara@pebblework'],
            'errors' => ['email' => 'Enter an email address like name@example.com.'],
        ],
        'code' => [
            'data' => ['email' => 'm…@example.com', 'resendIn' => 45],
        ],
        'code-wrong' => [
            'data' => ['email' => 'm…@example.com', 'resendIn' => 0],
            'errors' => ['code' => "That code isn't right. Check the latest email and try again."],
        ],
        'code-expired' => [
            'data' => ['email' => 'm…@example.com', 'resendIn' => 0],
            'errors' => ['code' => 'That code has expired. Send a new one below.'],
        ],
        'locked' => [
            'data' => ['email' => 'm…@example.com', 'resendIn' => 900, 'locked' => true],
        ],
    ],
    'shot' => 'code',
];
