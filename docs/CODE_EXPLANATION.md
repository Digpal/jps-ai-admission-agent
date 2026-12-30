# Code Explanation

This document explains the plugin in simple language, with the same flow you can describe in an interview.

## 1. Plugin start

`jps-ai-admission-agent.php` loads every class and starts `JPS_Agent_Plugin`.

On activation, `JPS_Agent_DB::activate()` creates tables, creates the enquiry table, and seeds verified school knowledge.

## 2. Browser to PHP

The widget in `chat-widget.js` sends:

```json
{"message":"Required Documents","language":"en","session_id":"jps-..."}
```

`JPS_Agent_REST::chat()` checks the nonce and rate limit, then calls `JPS_Agent_RAG::answer()`.

## 3. How a question is answered

`JPS_Agent_RAG::answer()` does this:

1. Detect Hindi or English.
2. Detect a simple intent such as fees or documents.
3. If the intent is unsafe to guess, return the safe fallback.
4. If a controlled tool can answer, use the verified FAQ text.
5. Otherwise retrieve chunks from MySQL.
6. Send those chunks to the LLM provider.
7. Save a short conversation history.
8. Return answer + sources.

## 4. How documents become searchable

Admin upload calls `JPS_Agent_Ingest::handle_upload()`.

- `JPS_Agent_Extractor` reads TXT, DOCX or PDF.
- `JPS_Agent_Chunker` splits the text.
- Chunks go into MySQL.
- `JPS_Agent_Embeddings::local_hash()` can store a vector for each chunk.

During chat, `JPS_Agent_Retriever` searches chunks. It does not reopen the original PDF.

## 5. How WordPress talks to the LLM

`JPS_Agent_LLM::generate()` reads the admin setting.

- `mock`: no internet call. It answers from retrieved text.
- `claude`: HTTPS call to Anthropic.
- `gemini`: HTTPS call to Google.

If Claude or Gemini fails, mock is used as a fallback.

## 6. Enquiry flow

The form posts to `/enquiry`. `JPS_Agent_Enquiries::create()` validates consent and mobile number, then inserts a row. Admins review rows in **Admission Enquiries**.

## 7. Practical example

Visitor: "दस्तावेज़ क्या चाहिए?"

1. Language becomes `hi`.
2. Intent becomes `documents`.
3. The documents tool returns the verified Hindi document list.
4. The widget shows the Hindi answer and the source page.

Visitor: "फीस कितनी है?"

1. Intent becomes `fees`.
2. The plugin refuses to invent a fee.
3. It asks the visitor to contact the school.
