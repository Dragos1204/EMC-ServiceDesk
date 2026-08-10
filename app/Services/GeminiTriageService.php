<?php

namespace App\Services;

use App\Models\AiTriageLog;
use App\Models\Incident;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class GeminiTriageService
{
    protected string $apiKey;

    protected string $model;

    public function __construct(?string $apiKey = null, ?string $model = null)
    {
        $this->apiKey = $apiKey ?? config('services.gemini.key', '');
        $this->model = $model ?? config('services.gemini.model', 'models/gemini-flash-latest');
    }

    public function triage(Incident $incident): array
    {
        $systemPrompt = 'Você é um analista de suporte nível N2. Responda ESTRITAMENTE em Português do Brasil (PT-BR), mesmo se a descrição do incidente estiver em outro idioma. Analise o incidente descrito e retorne apenas um JSON estritamente válido com os campos: priority, urgency, impact, suggested_root_cause, recommended_action, confidence. Não adicione explicações fora do JSON. Use os seguintes valores exatos para os enums: urgency => Baixa, Média ou Alta; impact => Baixo, Setorial ou Geral; priority => P1, P2, P3 ou P4. Os campos suggested_root_cause e recommended_action devem ser claros, técnicos e completamente traduzidos para Português do Brasil.';

        $payload = [
            'suggested_priority' => $incident->priority,
            'suggested_root_cause' => 'Não foi possível consultar a IA.',
            'raw_response_json' => [],
        ];

        if (empty($this->apiKey)) {
            $payload['suggested_root_cause'] = 'Não foi possível consultar a IA porque a GEMINI_API_KEY não está configurada.';
            $this->logTriageFailure($incident, $payload['suggested_root_cause']);
            $this->saveTriageLog($incident->id, $payload['suggested_root_cause'], $payload['raw_response_json']);
            return $payload;
        }

        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/{$this->model}:generateContent?key=" . config('services.gemini.key');

            $response = Http::timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post($url, [
                    'contents' => [[
                        'parts' => [[
                            'text' => $systemPrompt . "\n\nTítulo: {$incident->title}\n\nDescrição: {$incident->description}",
                        ]],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (! $response->successful()) {
                $payload['suggested_root_cause'] = 'Falha na comunicação com a IA.';
                $payload['raw_response_json'] = ['error' => $response->body()];
                $this->logTriageFailure($incident, $payload['suggested_root_cause']);
                $this->saveTriageLog($incident->id, $payload['suggested_root_cause'], $payload['raw_response_json']);
                return $payload;
            }

            // extrai o texto de resposta (usa helper de caminho JSON)
            $text = $response->json('candidates.0.content.parts.0.text') ?? ($response->json()['candidates'][0]['content']['parts'][0]['text'] ?? '{}');

            // limpa blocos de código Markdown ```json ... ``` antes de decodificar
            $cleanJson = preg_replace('/^```json\s*|\s*```$/m', '', trim((string) $text));

            $parsed = json_decode($cleanJson, true);
            if (! is_array($parsed)) {
                // se não foi possível decodificar, tenta decodificar diretamente o texto bruto
                $parsed = json_decode(trim((string) $text), true) ?: [];
            }

            $priority = $this->normalizePriorityEnum($parsed['priority'] ?? $incident->priority, $incident->priority);
            $urgency = $this->normalizeUrgencyEnum($parsed['urgency'] ?? 'Baixa');
            $impact = $this->normalizeImpactEnum($parsed['impact'] ?? 'Baixo');
            $suggestedRootCause = $this->normalizePortugueseText($parsed['suggested_root_cause'] ?? $parsed['suggestedRootCause'] ?? 'Não identificado');
            $recommendedAction = $this->normalizePortugueseText($parsed['recommended_action'] ?? $parsed['recommendedAction'] ?? 'Não identificado');

            // atualiza prioridade do incidente (aceita P1/P2/P3/P4 ou mantém valor atual)
            $incident->update([
                'priority' => $priority,
            ]);

            $payload['suggested_priority'] = $priority;
            $payload['suggested_root_cause'] = $suggestedRootCause;
            $payload['recommended_action'] = $recommendedAction;
            $payload['raw_response_json'] = array_merge($parsed, [
                'priority' => $priority,
                'urgency' => $urgency,
                'impact' => $impact,
                'suggested_root_cause' => $suggestedRootCause,
                'recommended_action' => $recommendedAction,
            ]);
            $this->saveTriageLog($incident->id, $suggestedRootCause, $payload['raw_response_json']);
        } catch (\Throwable $exception) {
            $payload['suggested_root_cause'] = 'Falha ao processar a triagem por IA.';
            $payload['raw_response_json'] = ['exception' => $exception->getMessage()];
            $this->logTriageFailure($incident, $exception->getMessage());
            $this->saveTriageLog($incident->id, $payload['suggested_root_cause'], $payload['raw_response_json']);
        }

        return $payload;
    }

    protected function saveTriageLog(int $incidentId, string $suggestedRootCause, array $rawResponseJson): void
    {
        AiTriageLog::create([
            'incident_id' => $incidentId,
            'raw_response_json' => json_encode($rawResponseJson, JSON_UNESCAPED_UNICODE),
            'suggested_root_cause' => $suggestedRootCause,
            'created_at' => Carbon::now(),
        ]);
    }

    protected function normalizePriorityEnum(string $priority, string $default): string
    {
        $map = [
            'p1' => 'P1',
            'p2' => 'P2',
            'p3' => 'P3',
            'p4' => 'P4',
            'prioridade 1' => 'P1',
            'prioridade 2' => 'P2',
            'prioridade 3' => 'P3',
            'prioridade 4' => 'P4',
        ];

        $normalized = trim((string) $priority);
        $key = mb_strtolower($normalized, 'UTF-8');

        return $map[$key] ?? $default;
    }

    protected function normalizeUrgencyEnum(string $urgency): string
    {
        $map = [
            'baixa' => 'Baixa',
            'media' => 'Média',
            'média' => 'Média',
            'alta' => 'Alta',
        ];

        $normalized = trim((string) $urgency);
        $key = mb_strtolower($normalized, 'UTF-8');

        return $map[$key] ?? 'Baixa';
    }

    protected function normalizeImpactEnum(string $impact): string
    {
        $map = [
            'baixo' => 'Baixo',
            'setorial' => 'Setorial',
            'geral' => 'Geral',
        ];

        $normalized = trim((string) $impact);
        $key = mb_strtolower($normalized, 'UTF-8');

        return $map[$key] ?? 'Baixo';
    }

    protected function normalizePortugueseText(string $text): string
    {
        $cleaned = trim((string) $text);

        if ($cleaned === '') {
            return 'Não identificado';
        }

        return preg_replace('/\s+/', ' ', $cleaned);
    }

    protected function logTriageFailure(Incident $incident, string $message): void
    {
        Log::warning('Triagem de IA falhou para incidente ' . $incident->id . ': ' . $message, [
            'incident_id' => $incident->id,
            'title' => $incident->title,
            'description' => $incident->description,
        ]);
    }
}
