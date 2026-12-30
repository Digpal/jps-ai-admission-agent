# JPS AI Admission Agent

Bilingual Hindi/English admission assistant for Jaintpur Public School.

Live website: https://jaintpurpublicschool.com

This repository is the interview/demo version of the WordPress plugin. It contains the application source, tests, and local Docker setup. It does not contain production passwords, API keys, or hosting credentials.

## What it does

- Answers admission questions in Hindi and English
- Uses verified school knowledge from public website pages
- Refuses to invent fees, dates, eligibility, or seat availability
- Retrieves uploaded PDF/DOCX/TXT knowledge from MySQL
- Stores admission enquiries and can email the school
- Runs on WordPress shared hosting with PHP and MySQL

## Architecture

```text
Parent question
  -> Chat widget
  -> WordPress REST API
  -> Intent rules / tools
  -> Hybrid retrieval from MySQL chunks
  -> Mock, Claude, or Gemini
  -> Answer with sources
```

Default runtime:

- LLM provider: `mock`
- Embeddings: local hash vectors
- No paid API calls unless an administrator configures keys

Important implementation notes:

- Local hash vectors are not semantic embeddings
- Known FAQ intents are answered by PHP rules/tools before RAG
- Claude and Gemini are optional HTTPS providers
- Production hosting is WordPress shared hosting, not Docker

## Local Docker setup

1. Install and start Docker Desktop.
2. From this folder:

```powershell
docker compose up -d
```

3. Open http://localhost:8092 and finish the WordPress install.
4. In WordPress admin, activate **JPS AI Admission Agent**.
5. Open the site and test the chat widget.

phpMyAdmin: http://localhost:8093

Local-only database login:

- Database: `jps_wp_local`
- User: `jps_wp`
- Password: `jps_wp_local_only`

Do not reuse these passwords on a live server.

## Tests

```powershell
php tests/run-php-tests.php
php tests/run-offline-rag-tests.php
python tests/test_plugin_files.py
```

## Interview summary

I built a WordPress admission assistant for shared hosting. It uses intent rules for verified FAQs, hybrid retrieval over MySQL chunks, and an optional Claude/Gemini generator. The default runtime is mock plus local hash vectors, so the demo can run without paid APIs. Enquiries are stored in a custom table and can be emailed to the school.

## Repository layout

```text
wordpress-plugin/jps-ai-admission-agent/   WordPress plugin source
tests/                                    Offline tests and fixtures
docs/                                     Architecture and interview notes
docker-compose.yml                        Local WordPress + MySQL + phpMyAdmin
```
