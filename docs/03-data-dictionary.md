# EMC ServiceDesk - Dicionário de Dados & DDL (MySQL 8.0)

## Tabelas Principais
- roles (id, name)
- users (id, role_id, name, email, password)
- assets (id, hostname, ip_address, mac_address, api_token, status)
- incidents (id, protocol, requester_id, technician_id, title, description, priority, status, mtta_deadline, mttr_deadline)
- ai_triage_logs (id, incident_id, raw_response_json, suggested_root_cause, created_at)