# Database Design

All tables use the WordPress prefix. On a typical site they look like this:

| Table | Purpose |
|---|---|
| `wp_jps_agent_documents` | Uploaded or seeded document records |
| `wp_jps_agent_chunks` | Searchable text passages |
| `wp_jps_agent_embeddings` | Optional vectors for each chunk |
| `wp_jps_agent_conversations` | Anonymous chat sessions |
| `wp_jps_agent_messages` | User and assistant messages |
| `wp_jps_admission_enquiries` | Admission enquiry form records |

## Documents

Important columns: `title`, `source_name`, `file_type`, `language`, `status`, `chunk_count`.

Status values: `pending`, `processing`, `ready`.

## Chunks

Each chunk belongs to one document. Indexes exist on `document_id` and `language`. A FULLTEXT index is created on `content` when MySQL supports it. Keyword search currently uses prepared `LIKE` queries so it still works if FULLTEXT is unavailable.

## Embeddings

One row per chunk and provider. The vector is stored as JSON in `vector_json`. PHP computes cosine similarity. This avoids needing a separate vector database on shared hosting.

## Conversations

`session_id` is a random browser value, not a student name or phone number. History is optional and can be turned off in settings.

## Enquiries

The enquiry table is unchanged from the first plugin version: parent name, student name, mobile, class, language, message, consent, status.

## Why separate tables?

School knowledge, chat history, and parent enquiries have different privacy and update needs. Keeping them separate makes search, cleanup, and admin screens safer.
