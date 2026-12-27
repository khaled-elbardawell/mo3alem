<?php

return [
    /*
    | Tools that preserve their destination during login or registration.
    | Keys are URL segments; values are existing named routes.
    */
    'auth_redirects' => [
        'wheel' => 'tools.wheel',
        'qr' => 'tools.qr',
        'certificates' => 'tools.certificates',
        'short-url' => 'tools.short-url',
        'smart-board' => 'tools.smart-board',
    ],
];
