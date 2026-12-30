# RAG Implementation

RAG means Retrieval-Augmented Generation. The plugin first finds school text, then asks the language model to answer from that text.

## Pipeline

1. **Upload** PDF, DOCX or TXT from **Knowledge Documents**.
2. **Extract** text in PHP.
3. **Clean** extra spaces and broken encoding.
4. **Chunk** into overlapping passages of about 800 characters.
5. **Store** chunks in `wp_jps_agent_chunks`.
6. **Embed** each chunk if an embedding provider is enabled.
7. **Retrieve** the best chunks for a question.
8. **Generate** a grounded answer.
9. **Cite** source titles.

## Extraction

- TXT: read the file and clean it.
- DOCX: open the ZIP and read `word/document.xml`.
- PDF: extract text operators from PDF streams. Scanned image PDFs will fail until OCR is done outside the plugin.

## Chunking

`JPS_Agent_Chunker::chunk()` keeps paragraphs together when possible. Overlap of about 120 characters reduces the chance that a sentence is split and lost.

## Embeddings

Default: `local_hash`. This creates a 256-number vector on the server with no paid API.

Optional:

- Gemini embeddings
- OpenAI embeddings

If embeddings are disabled, keyword search still works.

## Retrieval

The retriever does not load original uploaded files during chat.

1. Vector search reads embeddings in batches of 50.
2. Keyword search uses `LIKE` on chunk text, limited to 40 candidates.
3. Scores are merged and the top K chunks are returned.

Same-language chunks get a small score bonus.

## Grounding rules

- Fees and dates still use safe fallbacks unless verified data is added later.
- If retrieval finds nothing, the assistant says it does not have verified information.
- The mock provider copies retrieved text instead of inventing a new policy.

## Example

Question: "Which papers are needed for admission?"

The keyword and vector search can still match the documents chunk because both texts talk about certificates, Aadhaar and photographs. The answer then cites the verified knowledge seed or the uploaded document title.
