---
name: sabana-dual-auth-contract
description: Use when touching SABANA API routes, Sanctum authentication, admin portal routing, frontend axios clients, or the Laravel-to-OCR/NLP FastAPI contract. Keeps the citizen/admin token split and the ML JSON payloads consistent across services.
---

# SABANA dual-guard and service contracts

## Sanctum guards

`backend/config/auth.php` defines two Sanctum guards:

| Guard | Model | Used by |
| --- | --- | --- |
| `api` | `Citizen` | `/api/v1/citizen/...`, `/api/v1/auth/...` |
| `admin-api` | `Admin` | routes under `config('sabana.portal_prefix')` |

- All API routes live in `backend/routes/api.php` under `/api/v1`.
- Admin routes are nested under `config('sabana.portal_prefix')`, which reads `PORTAL_INTERNAL_PREFIX` (local value `sabana-center-63`).
- Admin group middleware: `auth:admin-api`, `abilities:admin`, `CheckAdminStatus`. `CheckAdminStatus` deletes the token and returns 403 when `is_active` is false.
- The frontend mirrors the prefix with `VITE_ADMIN_PORTAL_PREFIX`. If the two values drift, admin login and every admin API call break.

## Two axios clients — never mix them

| | Citizen | Admin |
| --- | --- | --- |
| File | `frontend/src/api/axios.ts` | `frontend/src/admin/api/axios.ts` |
| Token key | `sabana_token` | `admin_token` |
| Base URL | `VITE_API_BASE_URL` or `http://localhost:8000/api/v1/` | `${VITE_API_URL}/api/v1/${VITE_ADMIN_PORTAL_PREFIX}/` |
| Timeout | 30s | 60s |
| 401 handling | clears the citizen token | clears `admin_token` and `admin_user`, redirects to `/{prefix}/login` |

- Do not import the admin client into citizen code, or the reverse.
- Do not send a citizen token to an admin route, or an admin token to a citizen route. Cross-guard requests return 401, not 403.
- When adding an endpoint, put it in the correct guard group once. Never duplicate a route across both guards.

## Laravel → OCR / NLP contract

Client: `backend/app/Services/Ai/AiAnalysisService.php`.
URLs come from `backend/config/services.php` (`OCR_SERVICE_URL`, default `http://sabana_ocr:5001`; `NLP_SERVICE_URL`, default `http://sabana_nlp:5002`). Service containers are `sabana_ocr` and `sabana_nlp`, reachable only on `sabana_network`.

### 1. OCR — `POST {OCR}/ocr/extract` (timeout 30s)

Request:

```json
{ "image_url": "https://...", "field_labels": ["Nama", "NIK"] }
```

Response:

```json
{ "success": true, "full_text": "...", "matches": [] }
```

OCR enforces: image ≤ 5 MB, a domain whitelist (`res.cloudinary.com`, `storage.googleapis.com`, `s3.amazonaws.com`, `localhost`, `127.0.0.1`, `sabana_storage`, `minio`), and a 30s EasyOCR timeout.

### 2. NLP — `POST {NLP}/nlp/match` (timeout 15s)

Request:

```json
{ "ocr_text": "...", "fields": [{ "label": "Nama", "key": "nama", "value": "Budi" }] }
```

Response:

```json
{
  "success": true,
  "ocr_text_preview": "...",
  "results": [
    {
      "label": "Nama",
      "key": "nama",
      "input_value": "Budi",
      "ocr_value": "Budi",
      "keyword_found": "nama",
      "match_score": 100.0,
      "match_status": "cocok"
    }
  ],
  "summary": { "total": 1, "cocok": 1, "parsial": 0, "tidak_cocok": 0, "tidak_ditemukan": 0 }
}
```

`match_status` rules: score ≥ 90 → `cocok`; score ≥ 65 → `parsial`; keyword found but score < 65 → `tidak_cocok`; otherwise `tidak_ditemukan`. Fields whose `key` or `label` is shorter than 3 characters are skipped as OCR noise on both sides.

## Rules

- Fail soft. OCR/NLP errors log and return empty results (`success: false`); never bubble a 5xx into the citizen submission flow.
- Changing a JSON key means updating the PHP service, the FastAPI `app.py` models, and the tests in the same change.
- Keep PHP timeouts aligned with the FastAPI service limits.
- Do not add SSRF bypasses to the OCR whitelist without a security review.
