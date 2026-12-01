<?php

/*
 * A stand-in for the QR code, which the host draws with Fortify's
 * twoFactorQrCodeSvg(): the three corner squares of a QR code and nothing
 * that encodes anything, so the docs never show a code a phone could add.
 */
$qr = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 29 29" aria-hidden="true">'
    .'<rect width="29" height="29" fill="#fff"/>'
    .implode('', array_map(
        fn ($at) => '<rect x="'.($at[0] + 0.5).'" y="'.($at[1] + 0.5).'" width="6" height="6" fill="none" stroke="#18181b"/>'
            .'<rect x="'.($at[0] + 2).'" y="'.($at[1] + 2).'" width="3" height="3" fill="#18181b"/>',
        [[0, 0], [22, 0], [0, 22]],
    ))
    .'<path d="M10 3h9M10 26h9M3 10v9M26 10v9" stroke="#d4d4d8" stroke-dasharray="1 1"/>'
    .'<rect x="9.5" y="9.5" width="10" height="10" rx="1" fill="none" stroke="#d4d4d8" stroke-dasharray="1 1"/>'
    .'</svg>';

$codes = ['k7Rq2-mWx9d', 'pT4vn-8Hc3s', 'Lb6zq-Yf2kw', 'r9Dm4-tQx7p', 'Wc3hs-Nv8e2', 'f5Kpz-2Rm6t', 'Zq8wb-dL4y9', 'h2Ty7-vMc5n'];

// See tests/Blocks.php for what each key means.
return [
    'title' => 'Two-factor setup',
    'page' => true,
    'view' => 'settings.two-factor',
    'routes' => [
        'two-factor.setup' => 'GET settings/two-factor/{step?}',
        'two-factor.confirm' => 'POST user/confirmed-two-factor-authentication',
        'two-factor.finish' => 'POST settings/two-factor/finish',
        'settings.security' => 'GET settings/security',
    ],
    'states' => [
        'scan' => ['data' => ['step' => 'scan', 'qrSvg' => $qr, 'setupKey' => 'JBSWY3DPEHPK3PXPJBSWY3DP']],
        'confirm' => ['data' => ['step' => 'confirm']],
        'confirm-wrong' => [
            'data' => ['step' => 'confirm'],
            'bags' => ['confirmTwoFactorAuthentication' => ['code' => 'That code didn\'t work. Check the time on your phone is set automatically, then try the newest code.']],
        ],
        'codes' => ['data' => ['step' => 'codes', 'recoveryCodes' => $codes]],
        'codes-not-saved' => [
            'data' => ['step' => 'codes', 'recoveryCodes' => $codes],
            'errors' => ['saved' => 'Tick the box once your codes are somewhere safe.'],
        ],
    ],
    'shot' => 'scan',
    'extra' => ['confirm-wrong', 'codes'],
];
