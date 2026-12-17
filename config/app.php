<?php
declare(strict_types=1);

return [
    'app_name' => 'Bondly',
    'session_cookie_name' => 'smk_session',
    'session_ttl_seconds' => 60 * 60 * 24 * 7, // 7 hari
    'pagination' => [
        'default_page_size' => 20,
        'max_page_size' => 100,
    ],
];
