#!/bin/sh
cd /var/www
cat > /tmp/check_api_internal.php <<'PHP'
<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$request = Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
    'email' => 'admin@emc.local',
    'password' => 'password123',
]));
$response = $kernel->handle($request);
echo 'STATUS: ' . $response->getStatusCode() . "\n";
echo 'BODY: ' . $response->getContent() . "\n";
PHP
php /tmp/check_api_internal.php
