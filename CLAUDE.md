# Launchpad

A personal practice project for trying **AI features** and **new Laravel concepts**.
Each idea is built here as a separate "goal" module. If the team approves a goal,
it is ported by hand to the main product (staging first, then production).

> This is NOT production code. Never copy code from here directly to live.

---

## 1. Ground rules

- Launchpad lives in its own folder: `e:\wamp64\www\projects\launchpad`.
- It never reads, writes or deploys into `prospectgrabber-v2` (production) or `leadgrabber-staging` (staging).
- It has its own `.env`, API keys and queue worker. On this local machine it shares the MySQL DB `celcius_leadgrabber` with the main product's local copy. New tables must be goal-prefixed (e.g. `ticket_*`) and created by their own migrations only.
- Each goal is self-contained, so it can be shown, ported or deleted on its own.

## 2. Stack (mirror the main product, so porting is easy)

| Item | Value |
|---|---|
| PHP | 8.3 |
| Laravel | 12 |
| Queue driver | `database` (named queues, one per goal) |
| HTTP client | Laravel `Http` facade (Guzzle) |
| Config | `config/services.php` + `.env` keys, never hard-coded |
| API response shape | Same as the main product's `ApiResponseTrait` (success/error JSON) |
| Database | Local MySQL 8.2 (WAMP), shared with the local copy of the main product: `celcius_leadgrabber`. Local testing only. **Never run any `php artisan migrate*` command against it**: the user creates or changes tables by hand. Migration files may still be written (tests run them against in-memory SQLite, and they document the schema for porting). Tests use in-memory SQLite (`phpunit.xml`). |
| User model | `app/Models/User.php` is copied unchanged from `prospectgrabber-v2` (table `tbl_jg_accesslist`, JWT via `tymon/jwt-auth`). Keep it identical; don't "fix" it here. |
| AI provider | _Decide: Anthropic API direct, or OpenRouter / Vercel AI Gateway / Requesty_ |

## 3. Folder structure

One shared AI client, plus one module folder per goal.

```
app/
├── Services/
│   ├── AI/                     ← shared AI client (provider, model, retries, logging)
│   └── <GoalName>/             ← goal-specific business logic
├── Jobs/<GoalName>/
├── Enums/<GoalName>/
├── Events/<GoalName>/
├── Listeners/<GoalName>/
├── Http/
│   ├── Controllers/<GoalName>/
│   ├── Requests/<GoalName>/    ← Form Requests (validation)
│   └── Resources/<GoalName>/   ← API Resources (response shape)
└── Models/
routes/
├── api.php                     ← loads each file in routes/modules/
└── modules/<goal-name>.php
database/migrations/            ← prefix table names per goal, e.g. ticket_*
tests/Feature/<GoalName>/
```

Conventions:
- Queue name per goal, e.g. `ticket-analysis`.
- No AI API call runs inside a web request. AI work always runs in a queued job.
- Tests never call a real AI provider. Use `Http::fake()` and `Queue::fake()`.
- AI settings live in `config('services.ai.*')`, read from `AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL`, `AI_BASE_URL` and `AI_TIMEOUT`.

## 4. Goals

| # | Goal | Status |
|---|---|---|
| 1 | AI support ticket analysis | Not started |
| 2 | _next idea_ | — |

---

## Goal 1: AI support ticket analysis

### What it does
When a support ticket is submitted, the AI reads it and gives support agents a quick triage:
- a 2–3 line **summary** of the problem
- a **suggested category**, **priority** and **urgency**
- a one-line **reason** and a **confidence** score

The AI is **internal and advisory only**: it never changes what the user entered. Agents see
the suggestion next to the ticket and decide.

### Flow
1. `POST /api/tickets`: a Form Request validates the input, the ticket is saved, and the API returns immediately (201).
2. A `TicketCreated` event fires.
3. A queued listener or job (`AnalyzeTicketJob`, queue `ticket-analysis`) sends the ticket to the AI.
4. The AI returns JSON. The job validates it and saves it to `ticket_analyses`.
5. `GET /api/tickets/{id}` returns the ticket and its analysis (status: pending, completed or failed).

### Ticket input (same fields as the main product's support form)
- `subject` (required)
- `description` (required)
- `category` (user's choice; copy the list from the main product's form, which includes "Billing & Account")
- `priority` (user's choice)
- `affected_feature`
- optional account context for the AI (fake values are fine here): plan, credits left, account status

### Expected AI output (strict JSON)
```json
{
  "summary": "string, 2-3 lines",
  "suggested_category": "one of the allowed categories",
  "suggested_priority": "Low | Medium | High",
  "urgency": "Low | Medium | High | Critical",
  "reason": "one line",
  "confidence": 0.0
}
```
If the output isn't valid JSON, or a value isn't in the allowed lists, the job marks the analysis as failed.

### Tables
- `tickets`: id, subject, description, category, priority, affected_feature, timestamps
- `ticket_analyses`: id, ticket_id, status, summary, suggested_category, suggested_priority,
  urgency, reason, confidence, provider, model, input_tokens, output_tokens, duration_ms,
  error, timestamps

### Laravel concepts practised
- Form Request (validation)
- Enums (category, priority, urgency, analysis status) with Eloquent casts
- Event + queued Listener / Job with tries, backoff and a `failed()` handler
- A service class for the AI client, configured through `config/services.php`
- API Resource for the response
- Feature tests using `Http::fake()` and `Queue::fake()`

### Done when
- [ ] Submitting a ticket returns at once, and the analysis appears a few seconds later
- [ ] An AI error or bad JSON gives a `failed` analysis, and the ticket is unaffected
- [ ] Tests pass without any real AI call
- [ ] Porting to the main product would mean copying the goal folder and the shared AI client, running one migration, and adding one dispatch line in the ticket controller

---

## 5. Setup checklist

1. [x] `composer create-project laravel/laravel launchpad` (Laravel 12 installed in place)
2. [x] Database set in `.env`: local MySQL `celcius_leadgrabber` (no migrations run; tables are managed by hand)
3. [x] Queue tables (`jobs`, `job_batches`, `failed_jobs`) already exist in `celcius_leadgrabber`
4. [~] AI keys: placeholders are in `.env`; fill them once the provider is decided
5. [ ] Run the worker while testing: `php artisan queue:work --queue=ticket-analysis`
6. [x] This file is in the project root as `CLAUDE.md`
