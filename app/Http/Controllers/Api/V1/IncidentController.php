<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Services\GeminiTriageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class IncidentController extends Controller
{
    public function store(Request $request)
    {
        // Garantir leitura de JSON e normalizar prioridade quando fornecida
        $request->merge([
            'priority' => $this->normalizePriority($request->input('priority')),
        ]);

        $data = $request->validate([
            'requester_id' => ['nullable', 'integer'],
            'technician_id' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:open,resolved,closed'],
        ], [
            'requester_id.integer' => 'O campo solicitante deve ser um número.',
            'requester_id.exists' => 'O solicitante informado não existe.',
            'technician_id.exists' => 'O técnico informado não existe.',
            'title.required' => 'O título é obrigatório.',
            'title.max' => 'O título deve ter no máximo 255 caracteres.',
            'description.required' => 'A descrição é obrigatória.',
            'priority.string' => 'A prioridade deve ser uma string.',
            'status.in' => 'O status deve ser open, resolved ou closed.',
        ]);

        // Fallback para requester_id quando não informado
        $data['requester_id'] = $data['requester_id'] ?? ($request->user()->id ?? 1);

        // Se prioridade não informada, usar padrão 'media' para cálculos de prazo
        $data['priority'] = $data['priority'] ?: 'media';

        $protocol = $this->generateProtocol();

        $mttaDeadline = $this->calculateDeadline($data['priority'], 'mtta');
        $mttrDeadline = $this->calculateDeadline($data['priority'], 'mttr');

        $incident = Incident::create([
            'protocol' => $protocol,
            'requester_id' => $data['requester_id'],
            'technician_id' => $data['technician_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'status' => $data['status'] ?? 'open',
            'mtta_deadline' => $mttaDeadline,
            'mttr_deadline' => $mttrDeadline,
        ]);

        try {
            $triageService = app(GeminiTriageService::class);
            $triageService->triage($incident);
            $incident->refresh();
        } catch (\Throwable $e) {
            Log::error('Falha na triagem por IA: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Chamado criado com sucesso',
            'incident' => $incident,
        ], 201);
    }

    public function show(Incident $incident)
    {
        $incident->load(['requester', 'technician', 'aiTriageLogs']);

        return response()->json([
            'incident' => $incident,
        ], 200);
    }

    protected function generateProtocol(): string
    {
        $year = now()->format('Y');
        $sequence = Incident::count() + 1;

        return sprintf('INC-%s-%04d', $year, $sequence);
    }

    protected function normalizePriority(?string $priority): string
    {
        $priority = (string) Str::of($priority)->lower()->trim();

        return match ($priority) {
            'low', 'baja' => 'baixa',
            'medium', 'media' => 'media',
            'high', 'alta' => 'alta',
            'critical', 'critica' => 'critica',
            default => $priority,
        };
    }

    protected function calculateDeadline(string $priority, string $type): string
    {
        $priorityKey = strtoupper($priority ?? 'P4');

        $slaMatrix = [
            'P1' => ['mtta' => 15,  'mttr' => 120],
            'P2' => ['mtta' => 30,  'mttr' => 240],
            'P3' => ['mtta' => 120, 'mttr' => 480],
            'P4' => ['mtta' => 240, 'mttr' => 1440],
        ];

        $rule = $slaMatrix[$priorityKey] ?? $slaMatrix['P4'];
        $minutes = $rule[$type];

        return Carbon::now()->addMinutes($minutes)->toDateTimeString();
    }
}
