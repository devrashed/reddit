# GATE 1 — Gemini API Spike (Re-run with real credentials)

- Date: 2026-12-12
- Phase: 2 (Gate 1 of 5)
- Type: Research / verification (no production integration)
- Result: **BLOCKED** — real API connectivity and JSON/schema on the configured model PASS, but **Google Search Grounding is blocked by an account quota/billing 429**, so grounding metadata, citations, and grounded token usage could not be verified.

> No API key value was printed, logged, or written to any file. Requests used the `x-goog-api-key`
> header only. Temporary scripts/results lived outside the app and were deleted after the run.

---

## 1. Gate objective

Using the real Gemini API, verify that the configured model can return the existing report
(JSON) with **Google Search Grounding always enabled**, including grounding metadata, source
citations, and token usage — without changing prompts or production code.

---

## 2. Tested model / endpoint

- **Model ID:** `gemini-3.8-flash` (read from `GEMINI_MODEL`).
- **Base:** `https://generativelanguage.googleapis.com`.
- **Endpoint:** `POST {base}/v1beta/models/{model}:generateContent`.
- **Auth:** `x-goog-api-key` header (value never displayed).
- **Request approach:**
  - `systemInstruction.parts[].text` = existing system prompt (unmodified).
  - `contents[{role:user, parts:[{text}]}]` = existing user prompt (unmodified).
  - `tools: [{"google_search": {}}]` for grounded calls.
  - `generationConfig: {temperature:0.2, maxOutputTokens: ...}`, plus `responseMimeType:
    "application/json"` for the structured attempt.
- Prompts were produced by the real `DeepSeekPromptBuilder::build()` against an in-memory
  `RedditPost` (no DB writes, prompt text unchanged).

---

## 3. Real API results (actual)

### 3.1 Model availability — PASS
`GET /v1beta/models` → **200**, **50 models** returned, and **`gemini-3.8-flash` is available**.
Notable: `gemini-2.5-flash` returned `404 NOT_FOUND` — *"no longer available to new users; use
models/gemini-3.5-flash-lite"*. The docs' model table is stale for this account.

### 3.2 Plain generateContent (no tools) — PASS
`POST .../models/gemini-3.8-flash:generateContent` (temporary probe, `maxOutputTokens:16`) →
**200**, `finishReason: MAX_TOKENS` (budget artifact), `totalTokenCount: 19`.

### 3.3 Grounded generateContent (`tools:[{google_search:{}}]`) — BLOCKED
All grounded attempts returned:
```
status=429
error_status=RESOURCE_EXHAUSTED
error_message="You exceeded your current quota, please check your plan and billing details.
For more information on this error, head to: https://aistudio.google.com/docs/rate-limits.
To monitor your current usage, head to: https://ai.dev/rate-limit."
```
- Structured JSON + grounding (`responseMimeType: application/json` + tool) → **429**.
- Prompt-only JSON + grounding (no `responseMimeType`) → **429**.
- Cross-model confirmation of grounding 429:
  - `gemini-3.5-flash-lite` → 429 RESOURCE_EXHAUSTED
  - `gemini-3-flash-preview` → 429 RESOURCE_EXHAUSTED
  - `gemini-3.6-flash` → 429 RESOURCE_EXHAUSTED
  - `gemini-flash-latest` → plain `503 UNAVAILABLE`; grounded `429`.

**Interpretation:** the account/project can call `generateContent` normally, but the
**Google Search Grounding quota is exhausted or requires billing enabled**. This is an
account-level condition, not model-specific and not a code defect.

### 3.4 JSON parsing + existing schema validation (no tools) — PASS
Full existing prompt, `responseMimeType: application/json`, no tools:
- **status 200**, `finishReason: STOP`
- `json_decoded: true`
- **`AnalysisReportSchema`: valid (14/14 top-level keys, no problems)**
- Sample `main_pain_point`: *"Losing newly signed-up customers within the first week after onboarding."*
- Tokens: `promptTokenCount=819`, `candidatesTokenCount=803`, `totalTokenCount=2780`
  (gap = Gemini 3.x thinking tokens; important for token mapping later).

This proves the configured model can emit schema-valid JSON. It does **not** prove
JSON + grounding compatibility, because no grounded 200 could be obtained.

---

## 4. Grounding verification matrix

| Check | Result |
|---|---|
| Real connectivity | **PASS** (models 200; generateContent 200) |
| Configured model available | **PASS** (`gemini-3.8-flash`) |
| Plain generateContent | **PASS** |
| Google Search Grounding executed | **BLOCKED** (429 quota, all grounding models) |
| Grounding metadata returned | **BLOCKED** (none received) |
| Source titles/URLs | **BLOCKED** |
| Support segments / citation offsets | **BLOCKED** |
| Citation→source relationships | **BLOCKED** |
| Grounded token usage | **BLOCKED** |
| JSON parse + schema (no grounding) | **PASS** |
| JSON + grounding compatibility | **BLOCKED** (unverified) |
| Citation extraction strategy demonstrated | **BLOCKED** (no metadata) |

---

## 5. Errors actually tested vs reviewed

**Actually tested (real HTTP):**
- Invalid model (`gemini-does-not-exist-zzz`) → **404 NOT_FOUND**
  (`"...is not found for API version v1beta, or is not supported for generateContent..."`).
- Malformed request (missing `contents`) → **400 INVALID_ARGUMENT**
  (`"* GenerateContentRequest.contents: contents is not specified"`).
- Invalid/placeholder key (header only) → **400 INVALID_ARGUMENT**
  (`"API key not valid. Please pass a valid API key."`).
- Grounding request → **429 RESOURCE_EXHAUSTED** (quota/billing).
- Unavailable/overloaded model (`gemini-flash-latest`) → **503 UNAVAILABLE**.
- Retired model (`gemini-2.5-flash`) → **404 NOT_FOUND**.

**Reviewed only (not reproduced):**
- 401/403 with a *valid but unauthorized* key (not obtainable here).
- Forced 5xx beyond the observed 503.
- Connection timeout / TLS failure (connectivity was healthy).
- HTTP 200 with empty grounding metadata (could not reach a grounded 200).
- 429 backoff/retry timing (quota is persistent, so retry logic can't be validated live).

---

## 6. Decisions and justification

1. Verified non-grounded generation and schema separately, because grounding is quota-blocked —
   this isolates the blocker to the Search-grounding quota rather than the model or JSON mode.
2. Did **not** declare PASS: grounding, metadata, citation extraction, and grounded tokens are the
   core Gate-1 criteria and remain unverified.
3. Kept prompts and all production code untouched; credentials used read-only from `.env` via the
   existing runtime, never printed.
4. Chose `gemini-3.8-flash` (the configured, available model); avoided retired `2.5-flash`.

---

## 7. Limitations and unresolved risks

- **Grounding blocked:** cannot validate `groundingMetadata`, `groundingChunks`,
  `groundingSupports`, `searchEntryPoint`, or citation offsets until quota/billing is resolved.
- **JSON + grounding compatibility unverified:** the 200-OK JSON run had no tool; the tool run
  never returned 200. Whether `responseMimeType` and `google_search` can coexist is still unknown.
- **Thinking tokens:** Gemini 3.x `totalTokenCount` (2780) exceeds prompt+candidates (1622),
  so token persistence/mapping must account for thinking tokens.
- **Model drift:** account-level model availability differs from public docs (2.5-flash retired).

---

## 8. Exact files created or modified

- **Modified (this report):** `docs/phase-2/GATE-1-GEMINI-API-SPIKE.md`.
- **Created temporarily (outside the app, then deleted):**
  `/var/folders/.../T/kilo/gemini_spike.php`, `gemini_diag.php`, `gemini_json.php`,
  `gemini_ground_probe.php` and their `*_result.json` outputs.
- **No production source, prompts, `.env`, migrations, or DB records were modified.**

---

## 9. Commands executed (actual)

```
php artisan tinker --execute='... env GEMINI_* presence ...'   # key=SET, model=gemini-3.8-flash
php /var/folders/.../T/kilo/gemini_spike.php        -> WROTE (models 200; grounded 429)
php /var/folders/.../T/kilo/gemini_diag.php         -> WROTE (plain 200; grounded 429 across models)
php /var/folders/.../T/kilo/gemini_json.php         -> WROTE (200, STOP, schema valid)
php /var/folders/.../T/kilo/gemini_ground_probe.php -> WROTE (429 on 3 grounding models)
```
Temporary scripts and result files were then deleted.

---

## 10. Gate decision

**BLOCKED — NOT PASSED.**

- **Live connectivity:** PASS.
- **Configured model + JSON/schema (no grounding):** PASS.
- **Google Search Grounding, grounding metadata, citations, grounded token usage, and
  JSON+grounding compatibility:** **BLOCKED by 429 RESOURCE_EXHAUSTED** (account quota/billing).

To pass Gate 1, enable billing / wait for or raise the Search-grounding quota in the Google project
(AI Studio rate limits / Cloud Billing), then re-run only the grounded portion. Recommended next
spike: a single grounded call with the existing prompt; if 200, capture `groundingMetadata`,
extract citations by descending `endIndex`, and re-check schema.

## 11. Approval recommendation

**Do not start Gate 2 yet.** Resolve the grounding quota/billing blocker and re-run Gate 1's grounded
verification first, so grounding is proven before building the provider integration.
