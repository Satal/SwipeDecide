# TASKS.md — SwipeDecide Build Tasks

Complete these tasks in order. Each task should result in working, testable code before moving to the next. Run `php artisan test` after each task to verify nothing is broken.

**Read `CLAUDE.md` for all coding conventions and technical decisions before starting.**
**Read `docs/SPEC.md` for the full product specification and detailed behaviours.**

---

## Phase 1: Foundation

### Task 1.1 — Project Scaffold
**Goal:** A clean Laravel 11 project with all dependencies installed and configured.

- Create a new Laravel 11 project (via `composer create-project laravel/laravel`)
- Install and configure: Livewire 3, Alpine.js, Tailwind CSS
- Configure SQLite as the default database in `config/database.php` and `.env`
- Add `PRAGMA journal_mode=WAL;` to the SQLite connection config (for concurrency)
- Configure the `database` queue driver in `.env` (`QUEUE_CONNECTION=database`) and run `php artisan queue:table && php artisan migrate` to create the jobs table. This is required for non-blocking LLM calls.
- Create `config/swipedecide.php` with default values for `cards_per_round` (10), `enable_dislike_reasons` (true), `enable_prompt_enhancement` (true)
- Create `.env.example` with all SwipeDecide-specific variables (see CLAUDE.md)
- Create the base Blade layout (`resources/views/layouts/app.blade.php`):
  - Dark theme background (`bg-[#0b0b1a]`)
  - Load Google Fonts: Playfair Display (display) + DM Sans (body)
  - Mobile viewport meta tag
  - Max-width container centred (`max-w-lg mx-auto`)
- Configure Tailwind custom colours in `tailwind.config.js` — both `brand` and `swipe` colour palettes as defined in CLAUDE.md. **Verify** the custom colours compile correctly by checking the built CSS output includes the custom colour classes.
- Define named routes as they are created throughout all tasks. Convention: `dashboard`, `session.new`, `session.swipe`, `session.detail`, `session.summary`, `session.done`, `settings`, `share.view`, `collab.swipe`, `collab.compare`.

**Verify:** `php artisan serve` shows a blank dark page with correct fonts and dark background. `php artisan queue:work` starts without errors.

### Task 1.2 — Database Migrations & Models
**Goal:** All database tables created with properly configured Eloquent models.

Create migrations for all 8 tables as defined in SPEC.md Section 5. For each table:
- Use UUIDs as primary keys
- Use `$table->timestamps()` on all tables (provides both `created_at` and `updated_at`)
- Define all columns with correct types, nullable where specified
- Add default values where specified (e.g., `carried_forward` defaults to `false`, `cards_per_round` defaults to 10, `include_in_prompts` defaults to `true`)
- Add foreign key constraints with cascade deletes where appropriate
- Add indexes on: `sessions.status`, `cards.status`, `cards.round_id`, `rounds.session_id`

Create Eloquent models for all 8 entities:
- `Session` — has many Rounds, has many ExportLinks, belongs to LlmProvider (nullable)
- `Round` — belongs to Session, has many Cards
- `Card` — belongs to Round, belongs to source Card (nullable, self-referencing)
- `LlmProvider` — has many Sessions. **Important:** include `type` field (string: `openai`, `anthropic`, `ollama`, `custom`) which determines which provider class the factory instantiates. Enforce single default: when setting `is_default = true`, unset any existing default.
- `ExportLink` — belongs to Session
- `CollaborativeParticipant` — belongs to Session, has many CollaborativeSwipes
- `CollaborativeSwipe` — belongs to Card, belongs to CollaborativeParticipant
- `UserPreference` — standalone (only one row, use `firstOrCreate`)

All models must:
- Use `HasUuids` trait
- Use `$fillable` arrays
- Use PHP backed enums for status fields (create the Enum classes in `App\Enums`)
- Cast JSON columns to `array`
- Cast enum columns to their respective enum classes
- Cast `swiped_at` and timestamp fields to `datetime`

Create the enums:
- `CardStatus`: pending, liked, disliked, maybe, super_liked
- `SessionStatus`: active, completed
- `RoundStatus`: generating, in_progress, completed
- `ExportLinkType`: readonly, collaborative
- `LlmProviderType`: openai, anthropic, ollama, custom

**Verify:** `php artisan migrate` runs cleanly. Write a basic test that creates a Session → Round → Card chain and verifies relationships load correctly.

### Task 1.3 — LLM Provider Service
**Goal:** A working LLM abstraction that can call OpenAI-compatible APIs and Anthropic's API.

Create the service classes as defined in CLAUDE.md:
- `LlmProviderInterface` — the contract
- `OpenAiCompatibleProvider` — handles OpenAI, Ollama, LM Studio, Together, Groq (all use the same chat completions format)
- `AnthropicProvider` — handles Claude's native `/v1/messages` format (different request/response structure)
- `LlmResponseParser` — extracts and validates JSON from LLM responses. Must handle all 7 cases listed in CLAUDE.md. **Important:** the parser must support three distinct response schemas:
  1. **Suggestions**: `{"suggestions": [{"title": "...", "description": "..."}]}` — used for card generation
  2. **Prompt enhancement**: `{"enhanced_prompt": "...", "questions": [...]}` — used in Task 3.3
  3. **Preference update**: `{"updated_profile": "...", "changes": [...]}` — used in Task 4.1
  Implement separate parse methods (e.g., `parseSuggestions()`, `parseEnhancement()`, `parsePreferenceUpdate()`) that share the same JSON extraction/recovery logic but validate against their specific schema.
- `LlmProviderFactory` — given an `LlmProvider` model, returns the correct provider instance based on the model's `type` field. **Must also work without a database model**: when no `LlmProvider` rows exist, fall back to `.env` defaults (`LLM_DEFAULT_PROVIDER`, `LLM_DEFAULT_ENDPOINT`, `LLM_DEFAULT_API_KEY`, `LLM_DEFAULT_MODEL`). This dual-mode behaviour is essential because the Settings UI (Task 3.4) is not built until Phase 3.

Create a `GenerateCardsJob` (queued job):
- Accepts a Round model
- Calls the LLM provider with the appropriate prompt (Round 1 or refinement)
- Parses the response and creates Card records
- Updates Round status from `generating` to `in_progress`
- On failure: updates Round status to a sensible error state and stores the error message on the round (add `error_message` nullable text column to rounds if needed)

Create custom exceptions:
- `LlmConnectionException` — API unreachable, auth failed, timeout
- `LlmResponseParsingException` — JSON couldn't be extracted. Include raw response.

Create `PromptBuilder` service:
- `buildRound1Prompt(Session $session): array` — returns `['system' => '...', 'user' => '...']`
- `buildRefinementPrompt(Session $session, Round $round, string $customRefinement): array`
- `buildPromptEnhancementPrompt(string $userPrompt): array`
- `buildPreferenceUpdatePrompt(string $currentProfile, Session $session): array`
- All prompt templates as defined in SPEC.md Section 10
- Include preference profile in system prompt when available and enabled

**Verify:** Write unit tests with mocked HTTP responses for both OpenAI and Anthropic formats. Test all 7 JSON parser cases for the suggestions schema. Test that the factory falls back to `.env` defaults when no LlmProvider rows exist.

### Task 1.4 — Dashboard Screen
**Goal:** A working dashboard that lists sessions and allows navigation.

Create `App\Livewire\Dashboard` component:
- Queries sessions ordered by `updated_at` desc, paginated (20 per page with "Load more")
- Groups into "In Progress" (status=active) and "Completed" (status=completed)
- Each session card displays: title, date (human-readable e.g., "Today", "Yesterday", "3 Feb"), round count, status badge, liked+super-liked count
- "New Session" button navigates to prompt entry
- Tapping a session navigates to session detail
- Session deletion: swipe-to-delete or delete button with confirmation modal. Cascade-deletes all related data.
- Empty state when no sessions exist
- Style per SPEC.md Section 4.1

Create route: `GET /` → Dashboard component (named `dashboard`)

**Verify:** Page loads with empty state. Can navigate to new session. Can delete a session.

### Task 1.5 — Prompt Entry Screen
**Goal:** Users can enter a prompt, optionally use a template, and start a session.

Create `App\Livewire\PromptEntry` component:
- Prompt template chips at top (6 templates defined in SPEC.md Section 4.2)
- Tapping a chip fills the textarea with the template text
- Large textarea for the prompt
- "Generate Ideas" button:
  - Validates prompt is at least 10 characters (use a Form Request class)
  - Creates a new Session record (status=active, title auto-generated from first ~50 chars of prompt truncated at word boundary with "…" if needed, `cards_per_round` copied from current global config default)
  - Creates Round 1 record (status=generating)
  - Dispatches `GenerateCardsJob` to the queue
  - Redirects to swipe view (which will show loading state until the job completes)
- Loading state during LLM generation (spinner + "Generating ideas…" text) — handled by the SwipeView component via `wire:poll` checking round status
- **Error handling:** If the LLM call fails (job fails), the SwipeView shows a user-friendly error message with a "Retry" button that re-dispatches the job. Do not show raw error details. All session state is preserved.
- "Back to dashboard" link

Create route: `GET /session/new` → PromptEntry component (named `session.new`)

**Verify:** Can enter a prompt, generate cards (with a real or mocked LLM call), and be redirected to swipe view. Verify error state displays correctly when LLM is unreachable.

---

## Phase 2: Core Swiping Experience

### Task 2.1 — Swipe View: Livewire Component & Persistence
**Goal:** The server-side component that loads cards, persists swipes, and manages round state.

Create `App\Livewire\SwipeView` component:
- Receives session ID via route parameter (implicit route model binding)
- Loads current round and all its cards ordered by `sort_order`
- Determines current card index (first card with status=pending)
- If round status is `generating`: show loading state with `wire:poll.1s` checking for status change to `in_progress`. Show spinner + "Generating ideas…" text.
- If round status has an error: show error message with "Retry" button
- Exposes card data to Alpine.js for rendering
- Progress bar and "X of Y" counter showing position in round

Livewire actions:
- `swipeCard(string $cardId, string $status)` — updates card status and `swiped_at` in database. **This is the critical persistence point.** The Alpine.js handler fires this asynchronously — the card animation plays immediately (optimistic UI) and the Livewire call persists in the background. No batch saves.
- After all cards swiped: redirect to round summary

Tap buttons below card stack:
- ✕ (dislike), ? (maybe), ♥ (like), ⭐ (super like)
- Each calls the same `swipeCard` Livewire action

Create route: `GET /session/{session}` → SwipeView component (named `session.swipe`). If the session has no in-progress round (all rounds completed), redirect to session detail instead.

**Critical test:** Create a test that swipes 3 cards, then re-mounts the component (simulating a page refresh) and verifies it resumes at card 4 with the correct progress counter.

### Task 2.2 — Swipe View: Alpine.js Gesture Handler
**Goal:** Native-feeling swipe gestures with smooth animations.

Create Alpine.js swipe handler (`x-data="swipeCard()"` component):
- Track touch/mouse start position on `touchstart`/`mousedown`
- On `touchmove`/`mousemove`: translate card following finger/cursor using CSS `transform: translate()` (GPU-accelerated, no CSS transition during drag)
- Calculate decision based on final position:
  - dx > 100px → like (green "👍 Like" overlay)
  - dx < -100px → dislike (red "👎 Nope" overlay)
  - dy < -80px AND |dy| > |dx| → maybe (amber "🤔 Maybe" overlay)
- Show appropriate coloured overlay with text during drag, opacity proportional to distance
- On release:
  - If threshold met: animate card off-screen (CSS transition on transform + opacity), then fire Livewire `swipeCard` action
  - If not met: snap back to centre with spring-like transition
- Double-tap detection: track last tap timestamp. If two taps within 300ms → fire super like (gold "⭐ Love It!" overlay, card exits right with sparkle effect). **Single-tap on the card does nothing** — only the buttons below trigger on single tap, to prevent conflicts.
- Card stack visual: current card on top, next card slightly behind and scaled down slightly

**Verify:** Test on both touch (mobile viewport) and mouse (desktop). Verify gesture thresholds work correctly. Verify card animations are smooth with no jank. Verify double-tap fires super like and single-tap does nothing.

### Task 2.3 — Round Summary Screen
**Goal:** Show results of a round and allow refinement or completion.

Create `App\Livewire\RoundSummary` component:
- Loads the just-completed round and its cards
- Groups cards into four sections: ⭐ Super Liked, 👍 Liked, 🤔 Maybe, 👎 Passed
- Shows count summary at top
- Carried-forward cards show "↩ From last round" badge. Cards carried forward multiple times show "Seen 2x", "Seen 3x" etc. (calculate by following the `source_card_id` chain).
- Note under Maybe section: "These will carry forward to the next round"
- Editable refinement prompt textarea (pre-filled with default refinement text)
- "Refine & Next Round" button:
  - Creates new Round record (status=generating)
  - Duplicates maybe cards into new round with `carried_forward=true` and `source_card_id` set
  - Dispatches `GenerateCardsJob` for the new round (requests `cards_per_round` NEW suggestions; carried-forward maybes are added on top)
  - Shuffles carried-forward cards amongst new cards (randomise `sort_order` across all cards in the round)
  - Redirects to swipe view (which shows loading state until generation completes)
- "I'm Done" button:
  - Updates session status to completed
  - Remaining maybes treated as liked (update their status to `liked`)
  - Redirects to done screen

Create route: `GET /session/{session}/round/{round}/summary` → RoundSummary component (named `session.summary`)

**Verify:** After swiping all cards, summary shows correct groupings. Refinement creates a new round with carried-forward cards shuffled in. "Seen Nx" badge displays correctly for multi-carried cards.

### Task 2.4 — Session Done Screen
**Goal:** Show final results with export option.

Create `App\Livewire\SessionDone` component:
- Loads session and all super-liked + liked cards across all rounds
- **Deduplicated:** if a card was carried forward and swiped differently in a later round, show only the final status. Deduplicate by excluding cards whose ID appears as another card's `source_card_id` (i.e., keep only the latest version in the chain).
- **Ordered:** super-liked first, then liked. Within each group, ordered by round (latest first), then `sort_order`.
- Numbered list with title and description for each
- "Copy to clipboard" button — copies plain text list
- "Dashboard" button — returns to dashboard
- "New Session" button — goes to prompt entry

Create route: `GET /session/{session}/done` → SessionDone component (named `session.done`)

**Verify:** Completing a session shows all liked items, deduplicated. Copy to clipboard works. Carried-forward cards that were re-swiped appear only once.

### Task 2.5 — Session Detail & Resume
**Goal:** Users can view session history and resume in-progress sessions.

Create `App\Livewire\SessionDetail` component:
- Shows session title (editable inline), original prompt, date
- Vertical timeline of rounds with summary stats per round
- Tapping a round expands to show all cards with status indicators (colour-coded)
- If session is active and latest round is `generating`: show "Generating…" with spinner
- If session is active and latest round is `in_progress`: "Continue Swiping" button
- If session is active and latest round is `completed`: "Run Another Round" button
- If session is completed: "Run Another Round" button (reopens as active)
- "Export" button (placeholder until Phase 3, Task 3.5)

Create route: `GET /session/{session}/detail` → SessionDetail component (named `session.detail`)

**Verify:** Can view past rounds, resume swiping, and see card statuses. Running another round from a completed session correctly reopens it.

---

## Phase 3: Enhanced UX

### Task 3.1 — Undo Last Swipe
**Goal:** Users can undo their last swipe decision.

In `SwipeView` component:
- Track last swiped card ID in component state
- "Undo" button visible only when a last-swipe exists
- On undo: reset card status to `pending`, clear `swiped_at`, decrement current index
- Clear last-swiped state after undo (only one undo allowed per swipe)
- Animate the card back into the stack from its exit direction

**Verify:** Swipe a card right, undo, card reappears as pending. Can only undo once. Undo button hidden when no swipe to undo.

### Task 3.2 — Dislike Reason Chips
**Goal:** Optional quick-tap reasons after swiping left.

When `SWIPEDECIDE_ENABLE_DISLIKE_REASONS` is true:
- After a left swipe, show a small popover at the bottom with tappable chips
- Chips: "Too generic", "Too expensive", "Not their style", "Already have it", "Not practical"
- Tapping a chip: saves reason to `cards.dislike_reason`, dismisses popover
- Auto-dismiss after 2 seconds if no tap
- If user starts swiping next card, dismiss immediately
- Include dislike reasons in the refinement prompt (PromptBuilder must format them: include reason text alongside the disliked item in the prompt)

**Verify:** Swipe left, see reason chips, tap one, verify it's saved. Verify auto-dismiss at 2 seconds. Verify reasons appear in refinement prompt.

### Task 3.3 — Prompt Enhancement
**Goal:** LLM improves the user's prompt before generating cards.

When `SWIPEDECIDE_ENABLE_PROMPT_ENHANCEMENT` is true:
- Show "✨ Enhance Prompt" button on prompt entry screen
- On tap: dispatch a queued job that sends prompt to LLM using `PromptBuilder::buildPromptEnhancementPrompt()`. Use `wire:poll` to check for completion.
- **Parser note:** The response uses a different JSON schema (`{"enhanced_prompt": "...", "questions": [...]}`) than the suggestions parser. Use `LlmResponseParser::parseEnhancement()` (built in Task 1.3).
- Display response in a panel:
  - Enhanced prompt text in an editable textarea
  - "Use Enhanced" / "Keep Original" buttons
- If LLM returns clarifying questions: display as context cards (tappable chip groups)
- Answers appended to prompt before generation
- Save enhanced prompt to `sessions.enhanced_prompt`
- Save context answers to `sessions.context_answers` (JSON)

**Verify:** Prompt gets enhanced, context questions appear, answers are saved and included in generation.

### Task 3.4 — Multiple LLM Providers (Settings UI)
**Goal:** Users can configure multiple LLM providers through the UI.

Create `App\Livewire\Settings` component:
- List configured providers with name, type, endpoint, model
- Add new provider form: name, **provider type** (dropdown: OpenAI-compatible / Anthropic / Ollama / Custom), endpoint URL, API key, model name
- Edit existing provider
- Delete provider (with confirmation)
- "Test Connection" button per provider — calls `testConnection()`, shows success/failure toast
- Set default provider toggle (enforce single default: setting a new default unsets the previous one)
- On first load with no providers: auto-create one from `.env` defaults if `LLM_DEFAULT_API_KEY` is set
- Cards per round slider (5–20)
- Toggle for dislike reasons and prompt enhancement

Create route: `GET /settings` → Settings component (named `settings`)

**Verify:** Can add, edit, delete, test providers. Default provider is used for new sessions. Provider type correctly determines which provider class is used.

### Task 3.5 — Export: PDF and Share Link
**Goal:** Users can export sessions as PDF or shareable link.

Create `SessionExportService`:
- `generatePdf(Session $session): string` — returns PDF file path
  - Clean document: title, original prompt, all super-liked + liked items with descriptions (deduplicated, same logic as Done screen)
  - Use DomPDF with a dedicated Blade template (`exports/session-pdf.blade.php`)
- `createShareLink(Session $session): ExportLink` — creates a readonly export link with random token
- Share link route serves a simple read-only Blade view of the session's liked items

Add export buttons to SessionDone and SessionDetail screens.

Create routes:
- `GET /session/{session}/export/pdf` — downloads PDF
- `GET /share/{token}` — public read-only view (no auth) (named `share.view`)

**Verify:** PDF downloads with correct content. Share link is accessible without any auth.

---

## Phase 4: Preferences & Collaboration

### Task 4.1 — Preference Profile
**Goal:** The app builds and uses a preference profile across sessions.

Create `PreferenceProfileService`:
- `getProfile(): UserPreference` — returns the single UserPreference record (creates if not exists)
- `requestProfileUpdate(Session $session): array` — dispatches a queued job to send session data to LLM. Uses `LlmResponseParser::parsePreferenceUpdate()` (built in Task 1.3). Returns proposed changes.
- `applyUpdate(string $updatedProfile): void` — saves the updated auto_profile

Integrate with PromptBuilder:
- When `UserPreference.include_in_prompts` is true, append the preference profile to system prompts

Add to SessionDone component:
- After marking session complete, if preference profile exists or >1 session completed:
  - Call `requestProfileUpdate()`
  - Show proposed changes to user
  - "Accept" / "Reject" / individual toggle buttons
  - On accept: save updated profile

Add preference management to Settings:
- View current auto-generated profile (read-only display)
- Edit manual context (freeform textarea)
- Toggle "Include preferences in new sessions"
- "Reset preferences" button

**Verify:** After completing 2+ sessions, preference updates are proposed. Profile text appears in generation prompts.

### Task 4.2 — Collaborative Sessions
**Goal:** Two people can swipe on the same cards and compare results.

Create collaborative infrastructure:
- "Share for Comparison" button on SessionDetail — **only visible/enabled when Round 1 is completed** (all cards swiped). Creates an ExportLink with type=collaborative.
- Collaborative link URL: `GET /collab/{token}`
- On opening collab link:
  - Show name entry screen (save to `collaborative_participants`, store participant_token in cookie)
  - Load Round 1 cards from the original session
  - Present SwipeView but save swipes to `collaborative_swipes` table (not the original `cards` table)

Create `App\Livewire\CollaborativeSwipeView` component (note: **not** `CollaborativeSwipe`, to avoid name collision with the `App\Models\CollaborativeSwipe` Eloquent model):
- Same swipe UI as main SwipeView
- Saves to `collaborative_swipes` instead of updating `cards` directly
- On completion: redirect to comparison view

Create `App\Livewire\ComparisonView` component:
- Load original session owner's swipes (from `cards` table) and participant's swipes (from `collaborative_swipes`)
- Apply matching logic from SPEC.md Section 9.2
- Display grouped results: Perfect Matches, Strong Matches, Matches, Likely, Both Unsure, Conflicts
- Both the session owner and participant can access this view

Create routes:
- `GET /collab/{token}` → CollaborativeSwipeView (or name entry if new participant) (named `collab.swipe`)
- `GET /collab/{token}/compare` → ComparisonView (named `collab.compare`)

**Verify:** User A creates session and swipes. User B opens collab link, enters name, swipes on same cards. Comparison view shows correct match categories. Share button is hidden while Round 1 is in progress.

---

## Phase 5: Docker & Polish

### Task 5.1 — Docker Setup
**Goal:** Single `docker-compose up` gets the app running.

Create `Dockerfile`:
- Base: `php:8.3-fpm-alpine`
- Install extensions: pdo_sqlite, bcmath, gd, zip, pcntl
- Install Composer, copy project, install dependencies
- Install Node, build Tailwind/assets
- Install Caddy for reverse proxy
- Entrypoint script that:
  - Creates `/data/` directory if it does not exist
  - Runs `php artisan migrate --force`
  - Starts the queue worker (`php artisan queue:work --daemon`) in the background
  - Starts PHP-FPM + Caddy

Create `docker-compose.yml`:
- Single service
- Port mapping: 8080:80
- Volume: `./data:/data` for SQLite persistence
- Volume: `./.env:/app/.env` for config
- Healthcheck endpoint

Create `docker/Caddyfile` for the reverse proxy config.

**Verify:** `docker-compose up -d` from a clean clone starts the app at localhost:8080. Queue worker processes jobs. SQLite file is created in the volume.

### Task 5.2 — Optional Password Gate
**Goal:** Simple auth when APP_PASSWORD is set.

Create `OptionalPasswordGate` middleware:
- If `APP_PASSWORD` is not set in `.env`: skip (no auth)
- If set: check for a session cookie. If missing, show a simple password form.
- On correct password: set session cookie, redirect to requested page.
- Apply to all routes except share links (`/share/{token}`) and collab links (`/collab/{token}`)

Register in `bootstrap/app.php` (Laravel 11 style — no Kernel.php).

**Verify:** With APP_PASSWORD set, accessing any page shows login. Share links remain public.

### Task 5.3 — README & Documentation
**Goal:** Clear documentation for self-hosting.

Create `README.md`:
- Project description and screenshot
- Quick start (Docker)
- Manual installation steps
- Configuration reference (all .env variables)
- Supported LLM providers with example configs (including provider type values)
- Contributing guidelines
- Licence (MIT)

**Verify:** A new user can follow the README and get the app running.
