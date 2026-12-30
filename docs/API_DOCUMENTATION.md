# API Documentation

Base path on WordPress: `/wp-json/jps-admission/v1`

Local preview uses `/api` with the same chat and enquiry shapes.

## Authentication

Public widget routes:

- `GET /bootstrap` is public.
- `POST /chat` and `POST /enquiry` require header `X-WP-Nonce` with a valid `wp_rest` nonce.

Admin document and settings actions use WordPress admin nonces and `manage_options`. They are not public REST routes.

API keys are never part of these public endpoints.

## GET /bootstrap

Response:

```json
{
  "welcome": {
    "en": "Namaste! Welcome to Jaintpur Public School. How can we help you with admissions?",
    "hi": "नमस्ते! जैन्तपुर पब्लिक स्कूल में आपका स्वागत है। प्रवेश से संबंधित जानकारी के लिए हम आपकी क्या सहायता कर सकते हैं?"
  },
  "quick_questions": [
    {"id": "admission_process", "en": "Admission Process", "hi": "प्रवेश प्रक्रिया"}
  ]
}
```

## POST /chat

Request:

```json
{
  "message": "What documents are required?",
  "language": "en",
  "session_id": "jps-abc123"
}
```

Response:

```json
{
  "language": "en",
  "intent": "documents",
  "answer": "The admission requirements page lists: photocopy of birth certificate; ...",
  "sources": ["https://jaintpurpublicschool.com/admissions/admission-requirements/"],
  "handoff": false,
  "open_enquiry": false,
  "grounded": true,
  "provider": "tool"
}
```

## POST /enquiry

Request:

```json
{
  "parent_name": "Parent Name",
  "student_name": "Student Name",
  "mobile": "9876543210",
  "admission_class": "Class I",
  "preferred_language": "en",
  "message": "Please contact me",
  "consent": true,
  "website": ""
}
```

Success:

```json
{
  "id": 12,
  "status": "new",
  "message": "Your admission enquiry has been saved. The school office may contact you."
}
```

## Error responses

| Status | Meaning |
|---|---|
| 400 | Empty question, invalid mobile, missing consent, spam honeypot |
| 403 | Missing or invalid nonce |
| 429 | Rate limit exceeded |
| 500 | Database save failed |

Example:

```json
{
  "code": "rate_limited",
  "message": "Too many requests. Please wait a minute.",
  "data": {"status": 429}
}
```
