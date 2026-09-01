# LLM Engine Remediation (Track A) — Plan

> **Status:** In progress
> **Branch:** main

## Problem
`llmStep` devolvía el fallback porque el motor resolvía a `ElevenLabsAgentService` (agente realtime-audio, inservible como engine text→text). Tests `ElevenLabsAcceptanceTest` rojos.

## Tasks

### 1. Motor zen como engine text→text
- [x] Añadir `zen` block en `config/services.php` (`base_url`, `api_key`, `model`)
- [x] Hacer `OpenAiService` base-url-configurable (`?string $baseUrl = 'https://api.openai.com/v1'`)
- [x] Añadir reintentos en `OpenAiService::chat()` (3 intentos, backoff, para 429/502/503)
- [x] `AppServiceProvider`: precedencia `ZEN → OPENAI → ELEVENLABS → Fake`
- [x] `.env`: `ZEN_API_KEY`, `ZEN_BASE_URL=https://opencode.ai/zen/v1`, `ZEN_MODEL=laguna-s-2.1-free`

### 2. Verificación
- [x] `tests/Feature/Twilio/ElevenLabsAcceptanceTest.php` (2) — pasa (responde real, no fallback)
- [x] `tests/Unit/Infrastructure/Services/OpenAiServiceTest.php` (3) — éxito, retry, retries agotados
- [x] `vendor/bin/pint --dirty` — limpio
- [x] Suite completa: 842 tests / 2855 assertions — verde