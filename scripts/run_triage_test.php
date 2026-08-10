<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Incident;

$incident = Incident::where('protocol', 'INC-2026-TEST')->first();
if (! $incident) {
    echo "Incidente não encontrado\n";
    exit(1);
}

$svc = app(App\Services\GeminiTriageService::class);
$result = $svc->triage($incident);

echo "Triage result:\n";
print_r($result);

echo "\nLatest ai_triage_logs:\n";
$logs = App\Models\AiTriageLog::where('incident_id', $incident->id)->orderBy('id', 'desc')->get();
foreach ($logs as $log) {
    echo $log->id . ' - ' . $log->suggested_root_cause . ' - ' . $log->created_at . "\n";
}
