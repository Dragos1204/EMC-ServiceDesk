#!/bin/sh
cd /var/www

cat > /tmp/login.json <<'EOF'
{
  "email": "admin@emc.local",
  "password": "password123"
}
EOF

echo "== LOGIN REQUEST =="
cat /tmp/login.json

login_json=$(curl -sS -X POST http://127.0.0.1:9000/api/v1/auth/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  --data-binary @/tmp/login.json)

echo "== LOGIN RESPONSE =="
echo "$login_json"

token=$(printf '%s' "$login_json" | php -r 'echo json_decode(stream_get_contents(STDIN), true)["token"] ?? "";')
if [ -z "$token" ]; then
  echo "Failed to retrieve token"
  exit 1
fi

echo "TOKEN: $token"

cat > /tmp/incident.json <<'EOF'
{
  "requester_id": 1,
  "technician_id": 2,
  "title": "Teste de incidente API",
  "description": "Teste de triagem Gemini via endpoint",
  "priority": "alta"
}
EOF

echo "== INCIDENT REQUEST =="
cat /tmp/incident.json

incident_response=$(curl -sS -X POST http://127.0.0.1:9000/api/v1/incidents \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $token" \
  --data-binary @/tmp/incident.json)

echo "== INCIDENT RESPONSE =="
echo "$incident_response"
