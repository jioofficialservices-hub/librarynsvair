<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'LibraryNSV Air'),
    'url' => Env::get('APP_URL', 'http://localhost:8080'),
    'upload_max_mb' => (int) Env::get('UPLOAD_MAX_MB', '25'),
    'cover_max_mb' => (int) Env::get('COVER_MAX_MB', '5'),
];
