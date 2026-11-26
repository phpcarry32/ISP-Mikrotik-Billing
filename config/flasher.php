<?php

return [
    // Match the application's mount point for scripts, styles and adapters.
    'public_path' => rtrim((string) parse_url(env('APP_URL', ''), PHP_URL_PATH), '/'),
];
