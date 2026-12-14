# Phase 1 Audit Report — Gemini + Google Search Grounding Integration

- Date: 2026-12-12
- Application: Laravel 12.73.0 (PHP 8.5), "Unique Biz Idea"
- Scope: Read-only audit of the existing DeepSeek / AI analysis subsystem, prior to adding Google Gemini with Search Grounding.
- Status: **Audit complete. Nothing implemented. Awaiting Phase 2 approval.**

---

## সারসংক্ষেপ (Bangla)

- বর্তমানে অ্যাপে **একটাই AI স্টেজ** আছে: একজন অ্যাডমিন ম্যানুয়ালি একটি Reddit পোস্টে "Analyze" চাপলে, পোস্টের title + selftext + engagement দিয়ে **single DeepSeek call** হয় এবং structured JSON report সেভ হয়।
- এই রিপোর্টে বর্ণিত "Comment Analysis → External Research → Competitor Discovery → Source Verification" — এই **আলাদা কোনো স্টেজ কোডে নেই**। এগুলো শুধু প্রম্পটের ভেতরে objective হিসেবে লেখা; বাস্তবে কমেন্ট AI-তে যায় না (কোনো `RedditComment` model/service নেই)।
- "River AI Gateway" আলাদা ইন্টিগ্রেশন নয় — এটা শুধু OpenAI-compatible `base_url` (`ai_provider_configs.base_url`)।
- Queue job নেই; analysis **synchronous** HTTP request-এর ভেতরে চলে। তাই "job start snapshot" = request শুরুর মুহূর্তে provider+model snapshot।
-বর্তমান কোডে provider literal `'deepseek'` হিসেবে hardcoded, একাধিক জায়গায়। Gemini যোগ করতে হলে একটা ছোট provider abstraction + snapshot + grounding metadata storage দরকার।
- ডেটাবেসে Gemini result সংরক্ষণ করা সম্ভব (provider/model columns আছে), কিন্তু **citation/grounding storage নেই** — additive migration দরকার।

---

## 1. Complete list of AI/DeepSeek-related files

### Core AI services
| File | Role |
|---|---|
| `app/Services/Ai/DeepSeekClient.php` | HTTP transport to OpenAI-compatible endpoint; retry/backoff; JSON parse+validate; token extraction |
| `app/Services/Ai/DeepSeekPromptBuilder.php` | Builds system+user messages (the prompt) |
| `app/Services/Ai/RedditPostAnalysisService.php` | Orchestrator: lock, status, versioning, persistence |
| `app/Services/Ai/AnalysisInsightPersister.php` | Projects report into `pain_points` + `business_ideas` |
| `app/Services/Ai/AiProviderSettings.php` | Reads/writes `ai_provider_configs` (key/model/base_url) + env fallback |
| `app/Services/Ai/AiSettings.php` | Reads/writes `settings` group `ai` (timeout, content limit) |
| `app/Services/Ai/AiAnalysisQueryService.php` | Admin AI-analysis listing |
| `app/Services/Ai/PainPointQueryService.php` | Reporting listing (consumes persisted AI output) |
| `app/Services/Ai/BusinessIdeaQueryService.php` | Reporting listing (consumes persisted AI output) |
| `app/Support/AnalysisReportSchema.php` | Required report sections + evidence classification (validation contract) |
| `app/Exceptions/DeepSeekException.php` | Provider error carrying HTTP `statusCode` |

### Config
| File | Role |
|---|---|
| `config/deepseek.php` | api_key, base_url, path, model, connect/timeout, retries, temperature, max_output_tokens, json_mode, char limits, lock/stale |

### Controllers / requests / routes / views
| File | Role |
|---|---|
| `app/Http/Controllers/Admin/RedditPostController.php` | analyze / reanalyze / runAnalysis; catches `DeepSeekException` |
| `app/Http/Controllers/Admin/AiAnalysisController.php` | AI analysis list page |
| `app/Http/Controllers/Admin/SettingController.php` | read / reveal / save provider settings |
| `app/Http/Controllers/Admin/DashboardController.php` | "DeepSeek Tokens" metric (SQL sum) |
| `app/Http/Controllers/MemberOpportunityController.php` | member report view (reads completed analysis) |
| `app/Http/Requests/Admin/UpdateSettingsRequest.php` | validation (currently `provider in:openai_compatible`) |
| `app/Http/Requests/Admin/ReanalyzePostRequest.php` | confirm=accepted |
| `app/Models/AiAnalysis.php` | analysis model |
| `app/Models/AiProviderConfig.php` | provider config model (encrypted api_key) |
| `routes/web.php` | `:196-201` analyze/reanalyze, `:255-257` ai-analysis, `:367-375` settings |
| `resources/views/admin/settings/index.blade.php` | provider UI |
| `resources/views/admin/reddit-posts/analysis.blade.php` | report render |
| `resources/views/admin/ai-analysis/index.blade.php` | list; subtitle says "DeepSeek reports" |
| `resources/views/admin/dashboard.blade.php` | mentions "DeepSeek analysis" |
| `resources/views/components/analyze-button.blade.php` | frontend trigger |
| `resources/views/components/reanalyze-modal.blade.php` | re-analyze confirm |
| `resources/views/public/home.blade.php` | marketing copy mentions DeepSeek |
| `public/js/admin.js` | `runAiAnalysis` AJAX (180s timeout) |

### Tests (AI-relevant)
`tests/Feature/DeepSeekAnalysisTest.php`, `tests/Feature/SettingsTest.php`,
`tests/Feature/AnalysisReportingTest.php`, `tests/Feature/RedditPostsDashboardTest.php`,
`tests/Feature/WorkflowPreservationTest.php`, `tests/Feature/FinalQualityAssuranceTest.php`,
`tests/Feature/RedditDataSchemaTest.php`, `tests/Feature/RedditJsonImportTest.php`,
`tests/Feature/UserDashboardTest.php`.

### Env
`.env` currently has `DEEPSEEK_API_KEY=` (empty) and `DEEPSEEK_BASE_URL=https://api.deepseek.com`;
`.env.example` documents `DEEPSEEK_*`. No `GEMINI_*` keys exist yet.

> Note: **River AI Gateway is not a separate integration.** It is only an OpenAI-compatible
> `base_url` stored in `ai_provider_configs.base_url` (see `DeepSeekAnalysisTest.php:475-497`).

---

## 2. Actual execution flow (with files)

```
Admin clicks Analyze  (public/js/admin.js:520 POST)
  -> routes/web.php:196  admin.reddit-posts.analyze  (permission posts.analyze)
       -> RedditPostController::runAnalysis  (RedditPostController.php:183)
            -> RedditPostAnalysisService::analyze  (RedditPostAnalysisService.php:26)
                 - apiKey check via AiProviderSettings::apiKey
                 - Cache::lock "deepseek-analysis:{id}"  (:37)
                 - recoverStaleAnalysis (deepseek.stale_processing_minutes) (:148)
                 - block if pending/processing or completed without reanalyze
                 - create ai_analyses row: provider='deepseek', model=settings,
                   status='processing', version=n+1 (:77)
                 - DeepSeekPromptBuilder::build($post) (:94) -> messages
                 - DeepSeekClient::analyze($messages) (:95)
                      POST {base_url}{path}  (DeepSeekClient.php:53-67)
                      body: model, messages, temperature, max_tokens,
                            response_format=json_object
                      parseResponse -> decodeAnalysis -> validateResult
                      returns {result, provider:'deepseek', model, tokens}
                 - DB::transaction: update ai_analyses(completed) +
                   AnalysisInsightPersister::persist (:97)
                      -> pain_points + business_ideas (evidence JSON)
            -> JSON {status, version, provider, model, tokens, analysis, analysis_url}
```

- Current provider: **DeepSeek only** (hardcoded literal `'deepseek'` at
  `RedditPostAnalysisService.php:78` and `DeepSeekClient.php:157`).
- Non-AI steps: import (`RedditJsonImportService`), qualification
  (`PostQualificationService.php:22`), pending recheck (`RecheckPendingRedditPosts`).
  None call AI (asserted by `WorkflowPreservationTest.php:21`, `DeepSeekAnalysisTest.php:348`).

---

## 3. Current API call locations

There is exactly **one** outbound AI HTTP call:

- `app/Services/Ai/DeepSeekClient.php:53-67`
  `Http::timeout()->connectTimeout()->withToken()->acceptJson()
   ->withOptions(CaBundle::verifyOptions())->post($url, ...)`
- URL = `rtrim(baseUrl, '/')` + `config('deepseek.path')` = `{base}/chat/completions` (`:40-42`).
- Auth: `Authorization: Bearer {api_key}` (`:55`).
- TLS CA: `App\Support\CaBundle::verifyOptions()` (`:57`) -> `apply` to Gemini too.
- Retry: connection errors + HTTP 429/5xx, exponential backoff + `Retry-After` (`:68-123`, `:283-323`).
  401/402/403/other = no retry, typed messages.
- No other AI HTTP call in `app/`.

---

## 4. Prompt locations and dependencies

- Only source: `app/Services/Ai/DeepSeekPromptBuilder.php`.
  - System rules `:65-79`; user message + objectives `:81-100`; JSON schema example `:44-63`.
  - Dependencies: `deepseek.post_char_limit` (`:17`) and `AiSettings::contentLimit()` (`:18`)
    which reads `settings` key `ai.content_limit`.
- The prompt is **code-only** (not in DB, no prompt-management UI).
- Output is validated against `AnalysisReportSchema`
  (`SECTIONS`, `LIST_SECTIONS`, `CLASSIFICATION_SECTIONS`) in
  `DeepSeekClient::validateResult` (`:202-274`).
- **Rule for Phase 2: do not alter existing prompts.**

---

## 5. Database & migration analysis

### `ai_analyses`
After `2026_11_24_060000_align_ai_analyses_for_deepseek.php`:
`id, post_id(FK), provider(50, default 'deepseek'), model(100), analysis_type(50),
analysis_result(json), prompt_tokens(int|null), completion_tokens(int|null),
total_tokens(int|null), analysis_status(20), version(int), analyzed_at,
cost(10,6), error_message(text)`; unique `(post_id, version)`; index
`(post_id, analysis_status, id)`.
- Provider/model agnostic enough to store Gemini results.
- **No grounding/citation storage.**

### `ai_provider_configs` (`2026_11_25_090000...`)
`id, provider(50, default 'openai_compatible'), api_type(50), base_url(255),
model(150), api_key(text, encrypted cast)`.
- No unique constraint on `provider`.
- `AiProviderSettings::config()` always takes the **first row** (`:16`);
  `save()` mutates that same row (`:76-94`).
- Therefore switching provider today would overwrite the single credential set.

### `settings`
`group, key(unique), value(text), type`. AI group holds `ai.timeout`,
`ai.content_limit` (`AiSettings.php:11-15`). **No active-provider key.**

### Reporting tables
`pain_points.evidence` (json) and `business_ideas.evidence` (json) store
`{post, classification}` (`AnalysisInsightPersister.php:21-24`). No citation/source storage.

### Unused-for-AI
`reddit_comments` table and `reddit_posts.comments_collection_*` columns exist,
but no code path feeds comments to AI (no model, no collection service).

---

## 6. Existing architecture assessment

**A partial abstraction exists, but the provider is hardcoded at several layers.**

Good seams:
- `AiProviderSettings` (config), `DeepSeekClient` (transport),
  `DeepSeekPromptBuilder` (prompt), `RedditPostAnalysisService` (orchestration),
  `AnalysisInsightPersister` (projection), `AnalysisReportSchema` (contract).

Coupling that blocks Gemini:
- Literal `'deepseek'` provider (`RedditPostAnalysisService.php:78`, `DeepSeekClient.php:157`).
- `config('deepseek.*')` read inside transport (`DeepSeekClient.php:41,45,46,61-66`).
- `DeepSeekException` caught by controllers (`RedditPostController.php:198`).
- Lock key `deepseek-analysis:` (`RedditPostAnalysisService.php:37`).
- Validation `provider in:openai_compatible` (`UpdateSettingsRequest.php:20`).
- Dashboard label "DeepSeek Tokens" (`DashboardController.php:30,96`) and UI wording.
- Model/provider re-read from settings **during** the call; not snapshotted.
- Minor: `AiSettings` injected into `RedditPostAnalysisService` (`:22`) but unused.

**Recommendation:** a thin, useful abstraction (not over-engineering):
- `AiProvider` interface -> `DeepSeekProvider` (wraps existing client/prompt)
  and `GeminiProvider`.
- `AiProviderManager` selects exactly one active provider.
- `AiAnalysisResult` DTO (result, provider, model, tokens, grounding).
- Gemini grounding parser + citation extractor.
- Keep `DeepSeekPromptBuilder`, `AnalysisReportSchema`, `AnalysisInsightPersister` intact.

---

## 7. Gemini integration requirements

Direct Google API (not OpenAI-compatible):

```
POST https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent
Header: x-goog-api-key: {key}
Header: Content-Type: application/json
Body:
{
  "systemInstruction": {"parts":[{"text":"<system prompt>"}]},
  "contents": [{"role":"user","parts":[{"text":"<user prompt>"}]}],
  "tools": [{"google_search": {}}],
  "generationConfig": {"temperature":0.2,"maxOutputTokens":2500}
}
```

- **Grounding always enabled when Gemini is selected** (no toggle).
- Response text: `candidates[0].content.parts[].text`.
- Tokens: `usageMetadata.{promptTokenCount,candidatesTokenCount,totalTokenCount}`.
- Grounding: `candidates[0].groundingMetadata`:
  `webSearchQueries[]`, `searchEntryPoint.renderedContent`,
  `groundingChunks[].web.{uri,title}`,
  `groundingSupports[].segment.{startIndex,endIndex,text}` + `groundingChunkIndices[]`.

Settings: Provider (DeepSeek|Gemini), Model ID, API Key, grounding always-on.
Encrypted key storage via existing `encrypted` cast. Env fallbacks:
`GEMINI_API_KEY`, `GEMINI_MODEL`, `GEMINI_BASE_URL`, `GEMINI_TIMEOUT`, `GEMINI_RETRY_ATTEMPTS`.

Single active provider + snapshot: resolve active provider and model **once at
request start**, persist into `ai_analyses.provider/model`, pass to the chosen
provider. DeepSeek must issue no Gemini calls and vice versa.

---

## 8. Google Search Grounding compatibility (official docs)

Source: Google AI for Developers — *Grounding with Google Search*
(`ai.google.dev/gemini-api/docs/google-search`, plus `?generate-content=true`).

- `generateContent` uses `"tools":[{"google_search":{}}]` for current models;
  legacy models use `google_search_retrieval`.
- Supported models include current Gemini 3.x/4.x family plus Gemini 2.5 Flash-Lite / 2.0 Flash
  (per doc table). **Validate the exact Model ID against `/models` during implementation.**
- Billing: Gemini 3+ billed **per executed search query** (5,000 free/month, then $14/1k);
  Gemini <=2.5 billed per prompt. Default paid-tier cap **1,500 RPD** for Gemini 3+; `429` on limit.
- `webSearchQueries` is **not** a billing count; uncited reasoning queries are billed but omitted.
- `groundingMetadata` presence is the proof of grounding; **HTTP 200 alone is not proof**.
  Empty/missing `groundingChunks`/`groundingSupports` must be treated as ungrounded.
- Citations: `groundingSupports[].segment.{startIndex,endIndex}` index into the model text;
  splice by sorting supports by `endIndex` descending (Google's own example).

Key compatibility risks to verify before coding:
1. **Structured JSON vs `google_search` tool.** The app forces `json_object` + strict schema.
   Gemini structured output has model-dependent restrictions when built-in tools are enabled.
   Likely approach: grounding call **without** `responseSchema`, prompt for JSON, rely on the
   tolerant `decodeAnalysis` (fence strip + brace extraction) + `AnalysisReportSchema`, retry on invalid.
2. **Citation offsets index into JSON text, not prose.** Store raw grounding metadata; do not
   naively inject into readable report sections.
3. **Token field names differ** (`usageMetadata.*`), so a mapping layer is required.
4. **Grounding adds latency** (search + synthesis); re-check JS 180s timeout, PHP/web-server limits.
5. **Errors**: `429` (quota), `400` (tool/model/structured-output incompat), `403` (key), `5xx`.

---

## 9. Exact existing files to modify (Phase 2)

| File | Change |
|---|---|
| `app/Services/Ai/RedditPostAnalysisService.php` | Inject `AiProviderManager`; snapshot provider+model at start; persist grounding; generic exception; generalize lock/stale config |
| `app/Services/Ai/AiProviderSettings.php` | Per-provider credentials; active provider; Gemini support; per-provider save |
| `app/Services/Ai/AiSettings.php` | (if chosen) hold active provider |
| `app/Http/Requests/Admin/UpdateSettingsRequest.php` | Allow deepseek/gemini; conditional base_url/model/key; grounding always-on |
| `app/Http/Controllers/Admin/SettingController.php` | Pass/save Gemini fields |
| `resources/views/admin/settings/index.blade.php` | Provider select + conditional Gemini fields + "grounding always on" |
| `app/Http/Controllers/Admin/RedditPostController.php` | Catch base `AiProviderException`; optional grounding in response |
| `app/Http/Controllers/Admin/DashboardController.php` | "DeepSeek Tokens" -> "AI Tokens" |
| `resources/views/admin/dashboard.blade.php`, `ai-analysis/index.blade.php`, `reddit-posts/analysis.blade.php`, `components/reanalyze-modal.blade.php`, `public/home.blade.php` | Provider-agnostic wording; render grounding sources/citations |
| `app/Models/AiAnalysis.php` | Add `grounding_metadata` fillable + array cast |
| `app/Services/Ai/AnalysisInsightPersister.php` | Optionally include citations in evidence |
| `app/Exceptions/DeepSeekException.php` | Extend new base `AiProviderException` (keep BC) |
| `public/js/admin.js` | Provider-agnostic messages; timeout review |
| `.env.example` | Add `GEMINI_*` vars |
| `README.md` | Document provider selection + grounding |
| `config/deepseek.php` | Keep as-is (BC); optionally extract shared keys |

---

## 10. Exact new files to create

- `app/Contracts/Ai/AiProvider.php` (interface)
- `app/Services/Ai/AiProviderManager.php` (single active provider resolution)
- `app/Services/Ai/Providers/DeepSeekProvider.php` (wraps existing client/prompt)
- `app/Services/Ai/Providers/GeminiProvider.php`
- `app/Services/Ai/Gemini/GeminiClient.php` (HTTP + retry + CaBundle)
- `app/Services/Ai/Gemini/GeminiGroundingParser.php`
- `app/Services/Ai/Gemini/GeminiCitationExtractor.php`
- `app/Services/Ai/Dto/AiAnalysisResult.php`
- `app/Exceptions/AiProviderException.php`
- `app/Enums/AiProviderName.php` (optional)
- `config/gemini.php`
- `tests/Feature/GeminiAnalysisTest.php`
- `tests/Feature/AiProviderSwitchingTest.php`
- `tests/Feature/GeminiGroundingTest.php`
- optional `docs/AI_PROVIDERS.md`

---

## 11. Required database migrations (additive, reversible)

1. `add_grounding_metadata_to_ai_analyses` — nullable `json grounding_metadata`
   (webSearchQueries, chunks, supports, searchEntryPoint); optional `provider_request_id`.
2. `add_active_ai_provider_to_settings` — seed `ai.active_provider = deepseek`
   (group `ai`), or add `is_active` to `ai_provider_configs` (pick one; setting is simpler).
3. `add_unique_provider_to_ai_provider_configs` — only if moving to per-provider rows;
   add unique on `provider` after backfilling the existing row.
4. optional `index ai_analyses(provider, analyzed_at)` for reporting.

Rules: preserve existing DeepSeek rows, no column drops, safe `down()`.

---

## 12. Breaking changes and risks

- **Structured JSON + grounding tool incompatibility** (highest risk) -> prompt-only JSON +
  tolerant parse + retries may be required.
- **Citation offsets into JSON** -> store raw metadata; don't inject into prose.
- **Single-row provider config** overwrites credentials on switch -> per-provider storage + backfill.
- **No provider snapshot today** -> refactor before Gemini to avoid mid-flight mixing.
- **Hardcoded `'deepseek'`** in validation/UI/dashboard/tests -> generalize; several tests assert
  exact strings (`SettingsTest`, `AnalysisReportingTest:255-268`, `DeepSeekAnalysisTest`).
- **Synchronous latency/timeout** -> grounding slower; JS 180s, PHP `max_execution_time`, web server.
- **Quota/429 & per-query billing** -> track via Cloud Billing; `cost` column currently unused.
- **Model-ID drift** -> validate chosen ID supports `google_search`.
- **"200 OK but ungrounded"** -> treat as soft failure (retry/flag), not success.
- **Lock/stale config namespaced `deepseek.*`** -> generalize, keep defaults.
- **`APP_KEY` rotation** invalidates encrypted keys (unchanged behavior; now two keys).

---

## 13. Testing and verification plan

- DeepSeek regression: run `DeepSeekAnalysisTest`, `SettingsTest`, `AnalysisReportingTest`,
  `WorkflowPreservationTest` unchanged (default provider = deepseek).
- Provider switching: active=deepseek -> assert zero Gemini HTTP; active=gemini -> assert zero
  DeepSeek HTTP (`Http::preventStrayRequests` + explicit fakes).
- Snapshot: change settings during a faked slow call; persisted provider/model = start snapshot.
- Gemini connectivity/model: one `@group live` manual test against the real API; CI uses fakes.
  Validate the chosen `GEMINI_MODEL` supports `google_search`.
- Grounding proof: fake response with `groundingMetadata`; assert parsing + persistence;
  an ungrounded 200 response is rejected/retried.
- Citation extraction: offsets -> correct `cited_text` and source URIs; descending-splice correctness.
- Structured output: valid JSON, fenced JSON, truncated/invalid JSON -> completed vs failed;
  incomplete schema -> failed.
- Failures: 400 (tool/model), 401/403, 429 (retry/backoff), 5xx (retry), timeouts (`ConnectionException`).
- Queue/duplicate: lock + status conflict (409), stale recovery.
- Backward compat: existing `ai_analyses` render; report shows provider/model/citations;
  member view unaffected.
- End-to-end: Gemini Analyze -> grounded sources shown; re-analyze versioning preserved.
- Gates: `php artisan config:clear && php artisan test`; `./vendor/bin/pint --test`.

---

## 14. Recommended implementation sequence (Phase 2)

1. Spike (no merge): one throwaway curl/script for the chosen Gemini model —
   `generateContent` + `google_search` + JSON-in-text; confirm grounding metadata **and**
   JSON feasibility. Decide structured-output strategy.
2. Migrations (additive): `grounding_metadata`, active-provider setting, per-provider uniqueness/backfill.
3. Introduce `AiProvider` interface + `AiProviderManager` + `DeepSeekProvider` (wrap existing).
   Behavior identical; run DeepSeek regression.
4. Add `AiAnalysisResult` DTO + `grounding_metadata` cast + persist grounding.
5. Snapshot provider/model at request start in `RedditPostAnalysisService`.
6. Build `GeminiClient` + `GeminiProvider` + grounding parser + citation extractor (always-on tool).
7. Settings: validation + controller + Blade (provider select, Gemini model/key, grounding always-on).
8. UI: render grounding sources/citations; provider-agnostic labels/dashboard.
9. Exceptions: base `AiProviderException`; update controller catch.
10. Tests (fakes + one live gated) + full suite + Pint.
11. Docs/env example.

---

## Non-actions (Phase 1 rules respected)

- No source files modified.
- No new application files created (this report is the only new file).
- No database migrations run.
- No environment variables changed.
- No prompts altered.
- DeepSeek functionality untouched.
- Gemini is NOT integrated; this is analysis only.
