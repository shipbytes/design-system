<?php

// See tests/Blocks.php for what each key means.
return [
    'title' => 'Sign up',
    'page' => true,
    'view' => 'auth.sign-up',
    'routes' => [
        'sign-up' => 'GET sign-up',
        'sign-up.store' => 'POST sign-up',
        'verification.send' => 'POST email/verification-notification',
        'sign-in' => 'GET sign-in',
        'oauth.redirect' => 'GET auth/{provider}/redirect',
        'terms' => 'terms',
        'privacy' => 'privacy',
    ],
    'states' => [
        'form' => [],
        'email-taken' => [
            'old' => ['name' => 'Mara Okafor', 'email' => 'mara@example.com', 'terms' => '1'],
            'errors' => ['email' => 'There is already an account with this email. Sign in instead.'],
        ],
        'errors' => [
            'old' => ['name' => '', 'email' => 'mara@example', 'terms' => null],
            'errors' => [
                'name' => 'Enter your name.',
                'email' => 'Enter an email address like name@example.com.',
                'password' => 'Use at least 8 characters.',
                'terms' => 'Agree to the terms to create an account.',
            ],
        ],
        'sent' => [
            'data' => ['sentTo' => 'mara@example.com'],
        ],
        'sent-again' => [
            'data' => ['sentTo' => 'mara@example.com'],
            'session' => ['status' => 'verification-link-sent'],
        ],
    ],
    'shot' => 'form',
    'extra' => ['errors', 'sent'],
];
