# SwipeDecide

A mobile-first web app that turns AI-generated lists into a Tinder-style swipe experience. Describe what you're looking for, an LLM generates options as swipeable cards, and you swipe right (like), left (dislike), up (maybe), or double-tap (super like). Feedback refines subsequent rounds. Sessions persist across page refreshes.

## Features

- **Swipe Interface** -- Touch and mouse gesture support with smooth animations
- **Multi-Round Refinement** -- Likes, dislikes, and maybes feed back into the LLM for better suggestions each round
- **Session Persistence** -- Every swipe writes immediately to the database; resume exactly where you left off
- **Collaborative Sessions** -- Share a link, both people swipe independently, then compare matches
- **Preference Learning** -- Builds a preference profile over time from your swipe patterns
- **Prompt Enhancement** -- Optional AI-powered prompt improvement with clarifying questions
- **Export** -- PDF download, shareable links, clipboard copy
- **LLM-Agnostic** -- Works with OpenAI, Anthropic (Claude), Ollama, or any OpenAI-compatible endpoint
- **Self-Hostable** -- Single Docker container, SQLite database, zero external dependencies

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Framework | Laravel 12 |
| PHP | 8.3+ |
| Frontend reactivity | Livewire 3 |
| Client-side interactivity | Alpine.js 3 |
| Styling | Tailwind CSS 4 |
| Database | SQLite |
| PDF generation | DomPDF |
| Containerisation | Docker (Caddy + PHP-FPM) |

## Quick Start (Local Development)

### Prerequisites

- PHP 8.3+
- Composer
- Node.js 20+
- SQLite

### Setup

```bash
git clone <repo-url> swipedecide
cd swipedecide
composer setup
```

This runs: `composer install`, copies `.env.example` to `.env`, generates an app key, runs migrations, installs npm packages, and builds frontend assets.

### Development Server

```bash
composer dev
```

This starts all four processes concurrently:
- Laravel dev server (http://localhost:8000)
- Queue worker (for async LLM calls)
- Log tail (via Laravel Pail)
- Vite dev server (for hot reload)

### Running Tests

```bash
composer test
```

## Docker Deployment

### Quick Deploy

```bash
# Create data directory
mkdir -p data

# Copy and configure environment
cp .env.example .env
# Edit .env -- set APP_KEY, LLM_DEFAULT_API_KEY, etc.

# Build and run
docker compose up -d
```

The app will be available at http://localhost:8080.

### Environment Variables

| Variable | Description | Default |
|----------|------------|---------|
| `APP_KEY` | Laravel encryption key (generate with `php artisan key:generate --show`) | -- |
| `APP_PASSWORD` | Optional: set to require basic auth for all routes | -- |
| `APP_URL` | Public URL of the application | `http://localhost:8080` |
| `LLM_DEFAULT_PROVIDER` | Default LLM provider type (`openai`, `anthropic`, `ollama`, `custom`) | `openai` |
| `LLM_DEFAULT_ENDPOINT` | API endpoint URL | `https://api.openai.com/v1/chat/completions` |
| `LLM_DEFAULT_API_KEY` | API key for the default provider | -- |
| `LLM_DEFAULT_MODEL` | Model identifier | `gpt-4o` |
| `SWIPEDECIDE_CARDS_PER_ROUND` | Number of cards generated per round | `10` |

### Volume Mounts

| Path | Purpose |
|------|---------|
| `./data:/data` | SQLite database persistence |
| `./.env:/app/.env` | Environment configuration |

## LLM Provider Configuration

Providers can be configured either via environment variables (for the default provider) or through the Settings UI at `/settings`.

### Supported Providers

- **OpenAI** -- GPT-4o, GPT-4, GPT-3.5, etc.
- **Anthropic** -- Claude 4.5, Claude 4, etc. (native API format)
- **Ollama** -- Local models via Ollama
- **Custom** -- Any OpenAI-compatible API (Together, Groq, LM Studio, etc.)

### Adding via Settings UI

Navigate to `/settings`, click "Add Provider", and fill in:
1. **Name** -- Display name (e.g. "Claude API")
2. **Type** -- Provider type
3. **Endpoint URL** -- Full API endpoint
4. **API Key** -- Encrypted at rest
5. **Model** -- Model identifier

Use "Test Connection" to verify before saving.

## How It Works

1. **New Session** -- Enter a prompt (or pick a template) describing what you're looking for
2. **Optional Enhancement** -- Let the AI improve your prompt and ask clarifying questions
3. **Swipe Cards** -- Swipe through AI-generated options:
   - **Right / Heart** = Like
   - **Left / X** = Dislike (with optional reason chips)
   - **Up / ?** = Maybe (carried forward to next round)
   - **Double-tap / Star** = Super Like
4. **Round Summary** -- Review your choices, optionally add refinement notes
5. **Refine or Finish** -- Generate another round with improved suggestions, or mark complete
6. **Export** -- Download PDF, copy to clipboard, or create a shareable link

### Collaborative Mode

1. Complete at least Round 1 of a session
2. From the Session Detail page, click "Share for Comparison"
3. Share the generated link with someone else
4. They enter their name and swipe through the same cards
5. View the Comparison page to see matches, conflicts, and discussion points

## Project Structure

```
app/
├── Enums/           # CardStatus, SessionStatus, RoundStatus, etc.
├── Http/Middleware/  # OptionalPasswordGate
├── Jobs/            # GenerateCardsJob, EnhancePromptJob, UpdatePreferenceProfileJob
├── Livewire/        # All screen components
├── Models/          # Eloquent models with UUID primary keys
└── Services/        # LLM providers, prompt builder, exports
```

## Licence

MIT
