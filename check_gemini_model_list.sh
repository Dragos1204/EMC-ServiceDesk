#!/bin/sh
cd /var/www
key=$(grep '^GEMINI_API_KEY' .env | cut -d'=' -f2 | tr -d '"\r\n')
echo "Using key: ${key}"
curl -sS "https://generativelanguage.googleapis.com/v1beta/models?key=${key}"
