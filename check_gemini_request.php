<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$config = $app->make('config');
$key = $config->get('services.gemini.key');
$model = $config->get('services.gemini.model');

$url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}";

$payload = [
    'contents' => [[
        'parts' => [[
            'text' => "Teste de conexão Gemini com modelo {$model}. Informe um JSON simples."
        ]],
    ]],
];

$response = Illuminate\Support\Facades\Http::timeout(30)
    ->withHeaders(['Content-Type' => 'application/json'])
    ->post($url, $payload);

echo "URL: {$url}\n";
echo "STATUS: " . $response->status() . "\n";
echo "OK: " . ($response->successful() ? 'true' : 'false') . "\n";
echo "BODY:\n" . $response->body() . "\n";
