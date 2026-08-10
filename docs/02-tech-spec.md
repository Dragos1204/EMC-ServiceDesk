# EMC ServiceDesk - Especificação Técnica e Arquitetura

## Requisitos Funcionais (RF)
- RF-01: Autenticação JWT/Sanctum com perfis (Admin, Técnico N1/N2/N3, Usuário).
- RF-02: Gestão do ciclo de vida de incidentes/requisições (ITIL v4).
- RF-03: Ingestão de telemetria RMM enviada por script Python.
- RF-04: Triagem preditiva por IA Generativa retornando JSON estruturado.
- RF-05: Cálculo de prazos SLA com base em Urgência x Impacto.

## Matriz de SLA ITIL
- P1 (Crítica): MTTA 15min / MTTR 2h
- P2 (Alta): MTTA 30min / MTTR 4h
- P3 (Média): MTTA 2h / MTTR 8h
- P4 (Baixa): MTTA 4h / MTTR 24h

## Endpoints RESTful
- POST /api/v1/auth/login
- POST /api/v1/incidents
- GET /api/v1/incidents/{id}
- POST /api/v1/rmm/telemetry
- GET /api/v1/dashboard/kpis