<?php

return [
    /*
    | Request budgets are separate from saved-resource quotas in
    | teacher/resource_limits.php. Keep limiter names aligned with routes.
    */
    'social-authentication' => ['minute' => 10, 'hour' => 50],
    'competition-creation' => ['minute' => 5, 'day' => 30],
    'qr-code-creation' => ['minute' => 10, 'day' => 100],
    'qr-redirect' => ['minute' => 120, 'hour' => 2000],
    'short-link-creation' => ['minute' => 10, 'day' => 100],
    'short-link-redirect' => ['minute' => 120, 'hour' => 2000],
    'certificate-creation' => ['minute' => 10, 'day' => 100],
    'smart-board-creation' => ['minute' => 10, 'day' => 100],
    'smart-board-session-creation' => ['minute' => 5, 'day' => 50],
    'smart-board-session-updates' => ['minute' => 60],
    'smart-board-join' => ['minute' => 60],
    'smart-board-polling' => ['minute' => 60],
    'smart-board-responses' => ['minute' => 20],
    'typing-creation' => ['minute' => 10, 'day' => 100],
    'typing-entry' => ['session' => 15, 'network' => 600],
    'typing-actions' => ['minute' => 180],
    'trusted-user-creation' => ['minute' => 30, 'day' => 1000],
    'login' => ['minute' => 5],
    'verification' => ['minute' => 6, 'hour' => 20],
];
