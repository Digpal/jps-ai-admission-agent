# Project Architecture

**Project:** Jaintpur Public School AI Admission Assistant  
**Plugin:** `jps-ai-admission-agent`  
**Hosting:** BigRock shared hosting only — WordPress, PHP, MySQL  
**Last updated:** 28 December 2026

This upgrade keeps the existing admission chatbot and adds a genuine RAG pipeline that can run on ordinary WordPress shared hosting. There is no VPS, FastAPI, Python backend, Ollama, Docker, or self-hosted model.

---

## 1. Architecture diagram

```text
Parent / student browser
        |
        | HTTPS
        v
WordPress shared hosting
  Chat widget (JavaScript)
        |
        | REST + nonce
        v
PHP REST API  /wp-json/jps-admission/v1/chat
        |
        +--> safety rules (fees, dates, greeting, enquiry)
        +--> controlled tools (contact, documents, classes, facilities)
        +--> RAG retriever
        |      - MySQL chunks
        |      - optional embeddings
        |      - keyword fallback
        +--> conversation history
        +--> LLM provider
               - mock (default, no paid call)
               - Claude HTTPS API
               - Gemini HTTPS API
        |
        v
Grounded answer + source references
```

Admin users can upload PDF, DOCX and TXT files. PHP extracts text, chunks it, optionally creates embeddings, and stores everything in MySQL.

---

## 2. Technology stack

| Layer | Technology |
|---|---|
| Website | WordPress on shared hosting |
| Backend | PHP 7.4+ |
| Database | MySQL tables owned by the plugin |
| Frontend | Vanilla JavaScript chat widget |
| Retrieval | PHP cosine similarity + keyword search |
| Embeddings | Local hash vectors by default; Gemini or OpenAI optional |
| LLM | Mock by default; Claude or Gemini over HTTPS |
| Secrets | WordPress options, server-side only |

---

## 3. Component responsibilities

| Component | File | Job |
|---|---|---|
| Widget | `public/js/chat-widget.js` | Collect questions, show answers and sources |
| REST | `class-jps-agent-rest.php` | Validate nonce, rate-limit, call RAG |
| RAG | `class-jps-agent-rag.php` | Orchestrate rules, tools, retrieval, LLM |
| Ingest | `class-jps-agent-ingest.php` | Upload, extract, chunk, store |
| Retriever | `class-jps-agent-retriever.php` | Find relevant chunks without loading every document |
| LLM | `class-jps-agent-llm.php` | Mock, Claude, Gemini |
| Tools | `class-jps-agent-tools.php` | Controlled admission actions |
| Conversation | `class-jps-agent-conversation.php` | Short session history |
| Enquiries | `class-jps-agent-enquiries.php` | Store and manage admission enquiries |

---

## 4. Request flow

1. Visitor asks a question in Hindi or English.
2. Widget sends `message`, `language`, and `session_id` to WordPress.
3. PHP checks nonce, rate limit, and input length.
4. If the question is about fees, dates, greeting, contact, or enquiry, a safe rule answers it.
5. Otherwise PHP retrieves the top matching chunks from MySQL.
6. PHP sends the question, short history, and retrieved context to the selected LLM provider.
7. The default mock provider answers from retrieved text only.
8. The widget shows the answer and source titles.

The assistant never invents fees, dates, eligibility, or facilities.

---

## 5. Why this fits shared hosting

Shared hosting can run PHP on each web request and store data in MySQL. That is enough for RAG if we:

- ingest documents in small batches
- retrieve only top chunks
- keep API calls short with timeouts
- avoid background workers and local models

Ollama and FastAPI need a long-running server, so they are not used.

---

## 6. Existing features preserved

- Welcome messages in English and Hindi
- Quick question buttons
- Enquiry form and admin dashboard
- Verified `knowledge.json`
- Safe fallbacks for missing information
