# EMC ServiceDesk

![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Python 3.12](https://img.shields.io/badge/Python-3.12-3776AB?logo=python&logoColor=white)
![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![Gemini AI](https://img.shields.io/badge/Gemini-AI-8E75B2)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)
![ITIL v4](https://img.shields.io/badge/ITIL-v4-0078D4)
![PMBOK](https://img.shields.io/badge/PMBOK-Guide-0A66C2)

## Resumo Executivo
O EMC ServiceDesk é uma plataforma de gestão de incidentes e ativos orientada a ITIL e suporte avançado por IA generativa. Desenvolvido por Ericles Matheus Coelho da Silva (IT Coordinator / Arquiteto), o sistema integra Laravel 12, MySQL 8.0, Gemini AI e Docker para acelerar o atendimento, cálculo de SLA e triagem automática de incidentes.

## Arquitetura
```text
+--------------------+            +----------------------+
| Agente Python RMM  |            |    API Laravel 12    |
|  (agent/rmm_agent.py)|--------->| /app / /api/v1/rmm   |
|                    |            | /api/v1/incidents    |
+--------------------+            +----------------------+
           |                                  |
           | Telemtry POST                     | Chamada Gemini
           v                                  v
+--------------------+            +----------------------+
| Telemetria / RMM   |            | Google Gemini AI API |
|  Python + requests |            |  /v1beta/{model}:generateContent |
+--------------------+            +----------------------+
                                      |
                                      v
                             +---------------------------+
                             | Banco de Dados MySQL      |
                             | emc_servicedesk           |
                             +---------------------------+
```

## Matriz de SLA ITIL v4
| Prioridade | MTTA (min) | MTTR (min) | Descrição |
|-----------|------------:|-----------:|-----------|
| P1        | 15          | 120        | Crítico, interrupção total ou impacto de negócio severo |
| P2        | 30          | 240        | Alto, impacto significativo em áreas-chave |
| P3        | 120         | 480        | Médio, impacto em operação limitada ou parcial |
| P4        | 240         | 1440       | Baixo, impacto reduzido ou solicitação de melhoria |

## Subida Rápida
1. Clone o repositório:

```bash
git clone <repo-url> emc-servicedesk
cd emc-servicedesk
```

2. Copie o `.env.example` e ajuste variáveis se necessário:

```bash
copy .env.example .env
```

3. Inicie a aplicação com Docker:

```bash
docker compose up -d
```

4. Verifique se os containers estão ativos:

```bash
docker compose ps
```

5. Abra os serviços:
- API: http://localhost:9000
- phpMyAdmin: http://localhost:8080

## Links Importantes
- Documentação do projeto: `docs/`
- Playbook de testes e diagnósticos: `docs/PLAYBOOK.md`
- Agente Python: `agent/rmm_agent.py`
- Arquivos de configuração: `.env`, `docker-compose.yml`
