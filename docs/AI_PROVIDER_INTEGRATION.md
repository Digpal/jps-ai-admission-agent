# AI Provider Integration

The plugin uses a provider-independent PHP service in `class-jps-agent-llm.php`.

## Providers

| Provider | When it is used | Paid? |
|---|---|---|
| `mock` | Default | No |
| `claude` | Admin selects Claude and saves a key | Yes |
| `gemini` | Admin selects Gemini and saves a key | Yes |

Development and local testing stay on `mock`. Do not switch to Claude or Gemini until paid API use is approved.

## How a call is made

1. RAG builds messages: system rules, retrieved context, short history, user question.
2. `JPS_Agent_LLM::generate()` chooses the provider.
3. Claude uses `https://api.anthropic.com/v1/messages`.
4. Gemini uses `https://generativelanguage.googleapis.com`.
5. Timeout is 20 seconds.
6. If the external call fails, the plugin falls back to the mock grounded answer.

## Credentials

- Keys are stored in WordPress options.
- Settings page uses password fields.
- Existing keys are shown only as a mask.
- JavaScript never receives a key.

## Token and cost control

- Retrieve only a few chunks, default 4.
- Keep history short, default 8 messages.
- Limit answers to about 500 tokens.
- Rate-limit chat requests.
- Use mock mode while building.

## Embeddings

Embedding provider is separate from the LLM provider. Local hash embeddings need no API key. Gemini or OpenAI embeddings are optional and also stay server-side.
