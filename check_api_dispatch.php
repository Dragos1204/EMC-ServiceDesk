<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/api/v1/auth/login', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
    'email' => 'admin@emc.local',
    'password' => 'password123',
]));

$response = $app->handle($request);

echo "STATUS: " . $response->getStatusCode() . "\n";
echo "HEADERS:\n";
foreach ($response->headers->allPreserveCase() as $name => $values) {
    echo $name . ': ' . implode(', ', $values) . "\n";
}
echo "BODY:\n" . $response->getContent() . "\n";
