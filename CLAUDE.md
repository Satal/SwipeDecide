# CLAUDE.md — SwipeDecide

## Project Overview

SwipeDecide is a mobile-first, open-source web app that turns AI-generated lists into a Tinder-style swipe experience. Users enter a prompt, an LLM generates options as cards, and the user swipes right (like), left (dislike), up (maybe), or double-taps (super like). Feedback refines subsequent rounds. Sessions persist across page refreshes.

**Read `docs/SPEC.md` for the full product specification before starting any task.**
**Read `docs/TASKS.md` for the phased build order. Complete tasks in sequence.**

---

## Tech Stack

| Layer | Technology | Version |
|-------|-----------|---------|
| Framework | Laravel | 12.x |
| PHP | PHP | 8.3+ |
| Frontend reactivity | Livewire | 3.x |
| Client-side interactivity | Alpine.js | 3.x |
| Styling | Tailwind CSS | 3.x |
| Database | SQLite | (bundled) |
| PDF generation | DomPDF | via laravel-dompdf |
| Containerisation | Docker | Caddy + PHP-FPM |

---

## Coding Conventions

### General
- **Language:** British English in all user-facing strings, comments, and documentation
- **PHP version:** 8.3+ — use typed properties, enums, match expressions, named arguments, readonly properties where appropriate
- **Strict types:** `declare(strict_types=1);` in every PHP file
- **No unnecessary packages** — use built-in Laravel features before reaching for a package

### Laravel Specific
- **Primary keys:** UUIDs on all models. Use the `HasUuids` trait on every model.
- **Model conventions:** Follow Laravel naming: singular model names, plural table names, snake_case columns
- **Enums:** Use PHP 8.1+ backed enums for status fields (e.g., `CardStatus`, `SessionStatus`, `RoundStatus`)
- **Encryption:** All LLM API keys encrypted at rest using `Crypt::encryptString()` and `Crypt::decryptString()`
- **Mass assignment:** Use `$fillable` arrays, not `$guarded`
- **Relationships:** Always define both sides of relationships. Use eager loading to avoid N+1 queries.
- **Route model binding:** Use implicit route model binding with UUIDs
- **Form validation:** Use Form Request classes, not inline validation
- **Config:** All configurable values in `.env` with sensible defaults in `config/` files
- **Queue:** Use the `database` queue driver (`QUEUE_CONNECTION=database`). Run `php artisan queue:work` alongside the app. In Docker, the entrypoint starts the queue worker automatically.
- **Route naming:** All routes must be named. Convention: `dashboard`, `session.new`, `session.swipe`, `session.detail`, `session.summary`, `session.done`, `settings`, `share.view`, `collab.swipe`, `collab.compare`
- **Timestamps:** Use `$table->timestamps()` on all migrations. This provides both `created_at` and `updated_at` on every table for consistency.

### Livewire Specific
- **Component naming:** `App\Livewire\{ScreenName}` (e.g., `App\Livewire\Dashboard`, `App\Livewire\SwipeView`). Avoid naming a Livewire component the same as an Eloquent model (e.g., use `CollaborativeSwipeView` not `CollaborativeSwipe`).
- **Per-swipe persistence:** Every card swipe MUST immediately call a Livewire action that writes to the database. No batch saves. No client-side-only state for swipe decisions. **Optimistic UI:** Alpine.js should animate the card exit immediately — the Livewire call fires asynchronously in the background. The user must never wait for the server round-trip before seeing the next card.
- **LLM generation:** All LLM calls MUST be dispatched as queued jobs (`GenerateCardsJob`) using the `database` queue driver, not executed synchronously in Livewire actions. Use `wire:poll.1s` to check round status while generation is in progress. This prevents PHP-FPM worker exhaustion from long-running API calls.
- **Loading states:** Use `wire:loading` for quick actions. Use `wire:poll` + round status checking for LLM generation (which takes 5–30 seconds).
- **Alpine integration:** Use `@entangle` for shared state between Livewire and Alpine where needed. Use Alpine for animations, gestures, and UI-only state (drag position, overlay visibility). Use Livewire for all data persistence.

### Alpine.js Specific
- **Swipe handler:** Build a reusable Alpine component (`x-data="swipeCard()"`) that handles touch start/move/end and mouse equivalents
- **Double-tap detection:** Track last tap timestamp. If two taps within 300ms, fire super-like
- **Gesture thresholds:** Right swipe > 100px, left swipe < -100px, up swipe < -80px (and |dy| > |dx|)
- **Animations:** CSS transitions for card exit animations. Use `transform` and `opacity` for performance.

### Tailwind CSS
- **Mobile-first:** All styles mobile-first. Use `sm:`, `md:`, `lg:` for larger screens.
- **Max width:** Main content area capped at `max-w-lg` (32rem / 512px) and centred
- **Dark theme:** The app is dark-themed. Use dark background colours throughout.
- **Custom colours:** Define brand colours in `tailwind.config.js`:
  ```js
  colors: {
    brand: {
      gold: '#e2a93b',
      'gold-dark': '#d4942a',
    },
    swipe: {
      like: '#10b981',
      dislike: '#ef4444',
      maybe: '#f59e0b',
      'super-like': '#eab308',
    }
  }
  ```

### Testing
- **Feature tests** for all Livewire components (test the full request/response cycle)
- **Unit tests** for the LLM provider adapter (mock HTTP responses)
- **Test swipe persistence:** Write a test that swipes 3 cards, simulates a page refresh (new Livewire mount), and verifies the session resumes at card 4
- **Test JSON parsing:** Test valid JSON, markdown-wrapped JSON, partial JSON, and completely invalid responses

---

## Project Structure

```
swipedecide/
├── app/
│   ├── Enums/
│   │   ├── CardStatus.php          # pending, liked, disliked, maybe, super_liked
│   │   ├── SessionStatus.php       # active, completed
│   │   ├── RoundStatus.php         # generating, in_progress, completed
│   │   ├── ExportLinkType.php      # readonly, collaborative
│   │   └── LlmProviderType.php    # openai, anthropic, ollama, custom
│   ├── Livewire/
│   │   ├── Dashboard.php
│   │   ├── PromptEntry.php
│   │   ├── SwipeView.php           # Core swiping experience
│   │   ├── RoundSummary.php
│   │   ├── SessionDetail.php
│   │   ├── SessionDone.php
│   │   ├── ComparisonView.php
│   │   ├── Settings.php
│   │   └── CollaborativeSwipeView.php  # Named to avoid collision with CollaborativeSwipe model
│   ├── Jobs/
│   │   └── GenerateCardsJob.php       # Queued job for non-blocking LLM calls
│   ├── Models/
│   │   ├── Session.php
│   │   ├── Round.php
│   │   ├── Card.php
│   │   ├── LlmProvider.php
│   │   ├── ExportLink.php
│   │   ├── CollaborativeParticipant.php
│   │   ├── CollaborativeSwipe.php
│   │   └── UserPreference.php
│   ├── Services/
│   │   ├── Llm/
│   │   │   ├── LlmProviderInterface.php
│   │   │   ├── OpenAiCompatibleProvider.php  # Handles OpenAI, Ollama, LM Studio, etc.
│   │   │   ├── AnthropicProvider.php         # Handles Claude's native API format
│   │   │   ├── LlmResponseParser.php         # JSON extraction and validation
│   │   │   └── LlmProviderFactory.php        # Creates correct provider from model type or .env defaults
│   │   ├── PromptBuilder.php                  # Constructs prompts for each round
│   │   ├── PreferenceProfileService.php       # Manages preference auto-update
│   │   └── SessionExportService.php           # PDF, clipboard, share link generation
│   └── Http/
│       ├── Middleware/
│       │   └── OptionalPasswordGate.php       # Basic auth when APP_PASSWORD is set
│       └── Requests/
│           └── ... (Form Request classes)
├── config/
│   └── swipedecide.php             # App-specific config (defaults, prompt templates)
├── database/
│   └── migrations/
│       ├── create_sessions_table.php
│       ├── create_rounds_table.php
│       ├── create_cards_table.php
│       ├── create_llm_providers_table.php
│       ├── create_export_links_table.php
│       ├── create_collaborative_participants_table.php
│       ├── create_collaborative_swipes_table.php
│       └── create_user_preferences_table.php
├── resources/
│   └── views/
│       ├── layouts/
│       │   └── app.blade.php       # Base layout with dark theme, fonts
│       ├── livewire/
│       │   ├── dashboard.blade.php
│       │   ├── prompt-entry.blade.php
│       │   ├── swipe-view.blade.php
│       │   ├── round-summary.blade.php
│       │   ├── session-detail.blade.php
│       │   ├── session-done.blade.php
│       │   ├── comparison-view.blade.php
│       │   ├── settings.blade.php
│       │   └── collaborative-swipe-view.blade.php
│       ├── exports/
│       │   └── session-pdf.blade.php
│       └── components/
│           ├── card-stack.blade.php
│           ├── swipe-buttons.blade.php
│           ├── dislike-reasons.blade.php
│           ├── session-card.blade.php
│           └── prompt-templates.blade.php
├── routes/
│   └── web.php
├── docs/
│   ├── SPEC.md                     # Full product specification
│   ├── TASKS.md                    # Phased task list
│   └── prototype-reference.jsx     # React prototype (visual reference only, not used in build)
├── docker-compose.yml
├── Dockerfile
├── .env.example
└── CLAUDE.md                       # This file
```

---

## LLM Provider Interface

```php
<?php

declare(strict_types=1);

namespace App\Services\Llm;

interface LlmProviderInterface
{
    /**
     * Send a chat completion request and return the parsed suggestions.
     *
     * @param string $systemPrompt The system-level instruction
     * @param string $userPrompt The user's message content
     * @return array{suggestions: array<array{title: string, description: string}>}
     * @throws \App\Exceptions\LlmConnectionException
     * @throws \App\Exceptions\LlmResponseParsingException
     */
    public function generate(string $systemPrompt, string $userPrompt): array;

    /**
     * Test the connection to the LLM provider.
     *
     * @return bool True if connection successful
     */
    public function testConnection(): bool;

    /**
     * Get the display name of this provider.
     */
    public function getName(): string;

    /**
     * Get the model identifier being used.
     */
    public function getModel(): string;
}
```

### JSON Response Parser Requirements

The `LlmResponseParser` must handle three distinct response schemas, each with the same 7 recovery strategies:

**Response schemas:**
- **Suggestions** (`parseSuggestions()`): `{"suggestions": [{"title": "...", "description": "..."}]}`
- **Prompt enhancement** (`parseEnhancement()`): `{"enhanced_prompt": "...", "questions": [{"question": "...", "options": [...]}]}`
- **Preference update** (`parsePreferenceUpdate()`): `{"updated_profile": "...", "changes": ["..."]}`

**Recovery strategies (applied to all schemas):**
1. **Clean JSON** — parse directly
2. **Markdown-wrapped** — `` ```json\n{...}\n``` `` → strip fences, parse
3. **Preamble text** — `"Here are my suggestions:\n{...}"` → extract JSON object, parse
4. **Missing wrapper** — bare array `[{"title": "..."}]` → wrap appropriately for the schema
5. **Fewer items than requested** — accept and log warning
6. **More items than requested** — truncate to requested count
7. **Completely invalid** — throw `LlmResponseParsingException` with the raw response for debugging

**Validation:** After extracting JSON, validate required fields exist. For suggestions: each item must have `title` and `description` (fill missing fields with placeholders rather than dropping the item).

---

## Environment Variables

```env
APP_NAME=SwipeDecide
APP_URL=http://localhost:8080
APP_PASSWORD=                      # Optional: set a password to enable basic auth gate

DB_CONNECTION=sqlite
DB_DATABASE=/data/swipedecide.db   # Docker volume mount point
QUEUE_CONNECTION=database          # Required for non-blocking LLM calls

# Default LLM provider (can also be managed via Settings UI)
LLM_DEFAULT_PROVIDER=openai        # openai, anthropic, ollama, custom
LLM_DEFAULT_ENDPOINT=https://api.openai.com/v1/chat/completions
LLM_DEFAULT_API_KEY=
LLM_DEFAULT_MODEL=gpt-4o

# Defaults
SWIPEDECIDE_CARDS_PER_ROUND=10
SWIPEDECIDE_ENABLE_DISLIKE_REASONS=true
SWIPEDECIDE_ENABLE_PROMPT_ENHANCEMENT=true
```

---

## Critical Implementation Notes

1. **Swipe persistence is the #1 priority.** Every single swipe must write to the database immediately. If a user refreshes mid-round, they must resume at the exact card they were on. Test this explicitly.

2. **The swipe UI must feel native.** The card drag should have zero perceptible lag. Use CSS transforms (GPU-accelerated), not top/left positioning. The card should follow the finger/cursor exactly during drag with no transition, then animate out smoothly on release.

3. **Double-tap for super-like must not conflict with single tap.** Use a 300ms delay on single-tap actions, or better, don't have single-tap do anything on the card itself — only the buttons below trigger on single tap.

4. **Dislike reason chips must never block the flow.** They appear briefly after a left swipe, auto-dismiss after 2 seconds, and the next card is already visible/swipeable behind the reason popover. If the user starts swiping the next card, dismiss the reasons immediately.

5. **LLM response parsing must be bulletproof.** Users will connect various providers with different response formats. The parser must gracefully handle all the cases listed above.

6. **SQLite concurrency** — for collaborative sessions, use `WAL` journal mode (`PRAGMA journal_mode=WAL;`) to allow concurrent reads during writes. Set this in the database config or a migration.

7. **The preference profile is freeform text, not structured data.** This is deliberate — it needs to be both LLM-readable (as part of a prompt) and human-readable/editable. Don't over-engineer it with structured fields.

---

## Docker Setup

**Dockerfile** should use:
- `php:8.3-fpm-alpine` as base
- Install: `pdo_sqlite`, `bcmath`, `gd`, `zip`, `pcntl` extensions
- Caddy as reverse proxy (lighter than nginx, auto-HTTPS capable)
- Single `docker-compose.yml` with one service
- Volume mount for SQLite database at `/data/`
- Volume mount for `.env` file
- Entrypoint must start the queue worker (`php artisan queue:work --daemon`) alongside PHP-FPM + Caddy
- Entrypoint must create `/data/` directory if it does not exist before running migrations

**docker-compose.yml structure:**
```yaml
services:
  swipedecide:
    build: .
    ports:
      - "8080:80"
    volumes:
      - ./data:/data          # SQLite database persistence
      - ./.env:/app/.env      # Environment configuration
    environment:
      - APP_ENV=production
```
