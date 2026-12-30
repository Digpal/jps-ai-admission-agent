# Security Review

This is a local code review of the plugin. It is not a live-site penetration test.

## Controls in place

| Area | Control |
|---|---|
| REST chat and enquiry | WordPress nonce in `X-WP-Nonce` |
| Admin actions | `manage_options` plus admin nonces |
| SQL | `$wpdb->prepare`, `$wpdb->insert`, `$wpdb->update` |
| Input | `sanitize_text_field`, length limits, mobile validation |
| Output | `esc_html`, `esc_attr`, `textContent` in the widget |
| Rate limit | Transients per IP and action |
| Spam | Hidden honeypot field on the enquiry form |
| Secrets | API keys stored server-side and masked in admin |
| Uploads | PDF, DOCX, TXT only; limit is the smaller of 2 MB and the PHP upload limits |
| Privacy | Conversation storage is optional; session IDs are random |

## Remaining risks

- Public chat still needs a valid page nonce, but a determined visitor can send many questions until the rate limit stops them.
- PDF extraction is best-effort. A malicious PDF should still be treated as untrusted text and escaped on output.
- If an administrator enables Claude or Gemini, those providers receive the question and retrieved school text.
- Shared hosting logs may record outbound API errors. Keys are sent in headers, not in widget JavaScript.

## Not done in this local phase

- Live WordPress permission testing
- Real file-upload testing inside wp-admin
- Production HTTPS review on BigRock

Do not activate the plugin on the live website until these checks are approved.
