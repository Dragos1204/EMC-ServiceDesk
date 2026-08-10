#!/bin/sh
cd /var/www
key=$(grep '^GEMINI_API_KEY' .env | cut -d'=' -f2 | tr -d '"\r\n')
model=$(grep '^GEMINI_MODEL' .env | cut -d'=' -f2 | tr -d '"\r\n')
echo "Using model=${model}"
echo "POST https://generativelanguage.googleapis.com/v1beta/${model}:generateContent?key=${key}"
cat <<'EOF' > /tmp/gemini_payload.json
{
  "contents": [{
    "parts": [{
      "text": "Teste de conexão Gemini. Retorne um JSON simples com campo status."
    }]
  }]
}
EOF
curl -v -sS -X POST \
  -H 'Content-Type: application/json' \
  --data-binary @/tmp/gemini_payload.json \
  "https://generativelanguage.googleapis.com/v1beta/${model}:generateContent?key=${key}" || true
