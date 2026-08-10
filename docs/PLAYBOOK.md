# PLAYBOOK EMC ServiceDesk

## Objetivo
Manual Plug & Play para qualquer pessoa testar a aplicação EMC ServiceDesk com foco em triagem de incidentes, telemetria RMM e API REST.

## Pré-requisitos
- Docker e Docker Compose instalados.
- Acesso à internet para baixar imagens e conectar ao Gemini AI.
- Chave Gemini configurada em `.env` como `GEMINI_API_KEY`.
- Windows PowerShell para executar os scripts de teste.

## Passo a passo de setup
1. Clone o repositório:

```powershell
git clone <repo-url> emc-servicedesk
cd emc-servicedesk
```

2. Copie o arquivo de ambiente:

```powershell
copy .env.example .env
```

3. Configure o `.env` se necessário:
- `GEMINI_API_KEY`
- `GEMINI_MODEL=models/gemini-flash-latest`
- `DB_*` conforme padrão do projeto.

4. Inicie os containers:

```powershell
docker compose up -d
```

5. Verifique os containers:

```powershell
docker compose ps
```

6. Acesse:
- API: http://localhost:9000
- phpMyAdmin: http://localhost:8080

## Testes de API PowerShell
Os scripts a seguir usam `Invoke-RestMethod` para criar chamados com prioridades P1, P3 e P4. Ajuste o token de autenticação se necessário.

### 1. Teste P1 (Crítico)

```powershell
$uri = 'http://localhost:9000/api/v1/incidents'
$headers = @{ 'Accept' = 'application/json' }
$body = @{ 
    requester_id = 1
    title = 'Teste P1 - Crítico'
    description = 'Falha total no serviço com impacto de negócio imediato.'
    priority = 'P1'
}
Invoke-RestMethod -Uri $uri -Method Post -Headers $headers -Body ($body | ConvertTo-Json) -ContentType 'application/json'
```

### 2. Teste P3 (Médio)

```powershell
$uri = 'http://localhost:9000/api/v1/incidents'
$headers = @{ 'Accept' = 'application/json' }
$body = @{ 
    requester_id = 1
    title = 'Teste P3 - Médio'
    description = 'Interrupção parcial de funcionalidade com alternativa de contorno disponível.'
    priority = 'P3'
}
Invoke-RestMethod -Uri $uri -Method Post -Headers $headers -Body ($body | ConvertTo-Json) -ContentType 'application/json'
```

### 3. Teste P4 (Baixo)

```powershell
$uri = 'http://localhost:9000/api/v1/incidents'
$headers = @{ 'Accept' = 'application/json' }
$body = @{ 
    requester_id = 1
    title = 'Teste P4 - Baixo'
    description = 'Solicitação de alteração não urgente ou melhoria de processo.'
    priority = 'P4'
}
Invoke-RestMethod -Uri $uri -Method Post -Headers $headers -Body ($body | ConvertTo-Json) -ContentType 'application/json'
```

## Execução do agente Python
O arquivo do agente está em `agent/rmm_agent.py`.

### Configuração
- Verifique que `RMM_API_URL` e `RMM_API_TOKEN` estão configurados no ambiente, se necessário.
- Por padrão, o script usa `http://localhost:8000/api/v1/rmm/telemetry`.

### Executar manualmente

```powershell
python agent/rmm_agent.py
```

### Variáveis de ambiente opcionais

```powershell
$env:RMM_API_URL = 'http://localhost:9000/api/v1/rmm/telemetry'
$env:RMM_API_TOKEN = ''
python agent/rmm_agent.py
```

## Verificação de logs e banco
- Acesse `phpMyAdmin` em http://localhost:8080.
- Verifique a tabela `incidents`.
- Verifique a tabela `ai_triage_logs` para os resultados da triagem Gemini.

## Verificação de logs e banco
- Acesse `phpMyAdmin` em http://localhost:8080.
- Verifique a tabela `incidents`.
- Verifique a tabela `ai_triage_logs` para os resultados da triagem Gemini.

## Comandos de diagnóstico rápidos
### Verificar containers
```powershell
docker compose ps
```

### Verificar variáveis de ambiente do app
```powershell
docker compose exec app printenv | Select-String 'DB_|GEMINI_|RMM_'
```

### Verificar se o Laravel está respondendo
```powershell
Invoke-WebRequest -Uri 'http://localhost:9000/api/v1/incidents' -Method Get
```

### Verificar logs do Laravel
```powershell
docker compose exec app powershell -Command "Get-Content storage/logs/laravel.log -Tail 50"
```

### Verificar porta do MySQL e dados
```powershell
docker compose exec mysql mysql -u emc -pemc123 -e "SHOW DATABASES; USE emc_servicedesk; SHOW TABLES;"
```

## Observações
- `priority` deve usar P1/P2/P3/P4 para cálculo correto de SLA.
- O serviço de triagem Gemini depende de `GEMINI_API_KEY` válida.
- Se a API retornar erro, verifique `storage/logs/laravel.log`.
