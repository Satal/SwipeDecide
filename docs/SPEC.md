# SwipeDecide — Product Specification

**Version:** 0.3
**Date:** 10 February 2026
**Author:** Sam / Solutions Delivered
**Licence:** MIT (Open Source)
**Repository:** TBC

---

## 1. Overview

SwipeDecide is a mobile-first, open-source web app that turns AI-generated lists into a Tinder-style swipe experience. Users describe what they're looking for, an LLM generates options as swipeable cards, and the user swipes right (like), left (dislike), up (maybe), or double-tap (super like). Structured feedback is sent back to the LLM to refine and generate better options in subsequent rounds. Sessions persist in a local SQLite database, so users can leave mid-swipe and come back later without losing progress.

### Problem Statement

When using AI chat interfaces for brainstorming or decision-making, users receive long text lists that are hard to evaluate item-by-item. There's no structured way to provide feedback on individual suggestions, and if the page refreshes, everything is lost. The back-and-forth of typing "I liked 2, 5, and 7 but not the others" is clumsy and error-prone.

### Value Proposition

- **Faster decision-making** — evaluate one idea at a time with a simple gesture
- **Better AI refinement** — structured like/dislike/maybe/super-like data with optional reasons produces better follow-up suggestions than freeform text feedback
- **Persistent history** — never lose a brainstorming session; revisit and resume at any time
- **Learning preferences** — builds a preference profile over time, making first rounds progressively better
- **Collaborative decisions** — share a session so two people can swipe independently and compare matches
- **LLM-agnostic** — works with Claude, OpenAI, Ollama, or any OpenAI-compatible API endpoint
- **Self-hostable** — single Docker container, zero external dependencies

### Distribution Model

- **Open source** (MIT licence) — anyone can self-host for free
- **Optional hosted version** — potential future freemium SaaS at swipedecide.app (free tier: 3 sessions/month, paid tier: £5/month unlimited)
- Users always bring their own LLM API keys, so hosting costs are minimal

---

## 2. User Personas

### Primary: "Solo Decision Maker"
Someone using AI to brainstorm ideas (gift ideas, business names, holiday destinations, etc.) who wants a more intuitive way to evaluate and refine suggestions.

### Secondary: "Household Pair"
Two people on the same self-hosted instance (e.g., a couple) who swipe independently on the same prompt, then compare matches to find common ground.

---

## 3. User Flows

### 3.1 New Session

```
Dashboard → "New Session" → Enter prompt (or tap a template to pre-fill)
    → (Optional) "Enhance Prompt" button → LLM suggests improvements / asks clarifying questions
    → (Optional) Context cards → quick tappable questions (budget, occasion, constraints)
    → Submit → Loading state while LLM generates
    → Cards appear → Swipe through cards:
        - Right = Like (green ♥)
        - Left = Dislike (red ✕)
        - Up = Maybe (amber ?)
        - Double-tap = Super Like (gold ⭐)
    → (Optional) After dislike: quick-tap reason chips ("Too generic", "Too expensive", etc.)
    → Round summary screen (super liked / liked / maybe / disliked split)
    → Edit custom refinement prompt if desired
    → "Refine" → Maybe items carry forward + new cards generated → Swipe again
    → OR "I'm Done" → Session marked complete → Return to dashboard
```

### 3.2 Resume Session

```
Dashboard → Tap in-progress session
    → Session timeline showing all rounds
    → "Continue" button on latest incomplete round
    → Picks up from exact card position
    → OR tap any past round to review swipe decisions
```

### 3.3 Review Completed Session

```
Dashboard → Tap completed session
    → Session timeline with all rounds
    → View all items per round with their swipe status
    → "Run Another Round" to reopen the session
    → "Export" to generate PDF, shareable link, or copy to clipboard
```

### 3.4 Export

```
Session view → "Export" button
    → Choose format:
        → PDF summary: Clean doc with session title, prompt, and final liked/super-liked items
        → Share link: Read-only public page showing the session results (token-based)
        → Clipboard: Plain text list of liked items
```

### 3.5 Mid-Session Recovery

```
User is swiping → Browser refresh / close / crash
    → Reopen app → Dashboard shows session as "In Progress"
    → Tap to resume → Returns to exact card (each swipe saved immediately)
```

### 3.6 Collaborative Session

```
User A creates a session and swipes through cards
    → Session detail → "Share for Comparison" button
    → Generates a link (works on same self-hosted instance)
    → User B opens link → Sees same cards → Swipes independently
    → Either user can view "Compare" screen showing:
        - Matches (both liked/super-liked)
        - Conflicts (one liked, one disliked)
        - One-sided (only one person swiped this way)
    → Matches highlighted as the recommended picks
```

---

## 4. Screen-by-Screen Breakdown

### 4.1 Dashboard
- App header: SwipeDecide logo/wordmark
- **"New Session"** prominent CTA button
- List of sessions grouped: **In Progress** (top), **Completed** (below)
- Each session card shows:
  - Title (auto-generated from prompt, editable)
  - Date created
  - Round count
  - Status badge (In Progress / Completed)
  - Liked/super-liked count summary
  - Collaborative indicator if shared
- Tap session → Session Detail view
- Swipe left or long-press on session card → delete option (with confirmation)
- Empty state for first-time users
- Paginated: 20 sessions per page with "Load more" button

### 4.2 New Session — Prompt Entry
- **Prompt template chips** at top (tappable, pre-fill the text area):
  - 🎁 Gift ideas — "Personalised gift ideas for [person] who loves [interests]"
  - 🏢 Business names — "Business name ideas for a [type] company that [does what]"
  - 🍽️ Dinner ideas — "Dinner recipes for tonight using [ingredients/constraints]"
  - 🏖️ Holiday destinations — "Holiday ideas for [group] who enjoy [activities], budget [£X]"
  - 📚 Book recommendations — "Book recommendations for someone who loved [books/genres]"
  - 🏠 Home improvements — "Weekend project ideas for [space/budget]"
- Large text area for the prompt
- **"✨ Enhance Prompt"** button (optional) — sends prompt to LLM for improvement suggestions, presents enhanced version for user to accept/edit/reject
- Helper text: "Be specific — include context, preferences, and constraints"
- **"Generate Ideas"** button

### 4.3 Context Cards (Optional, between prompt and generation)
- Appears if the LLM prompt enhancement step identifies useful clarifying questions
- Presented as 3-4 quick questions with tappable chip answers:
  - "What's your budget?" → £0-25 / £25-50 / £50-100 / £100+
  - "What's the occasion?" → Birthday / Christmas / Anniversary / Just because
  - "Any constraints?" → freeform short text
- "Skip" option to proceed without answering
- Answers appended to the prompt automatically

### 4.4 Swipe View (Core Experience)
- **Header bar:** Round number (left), card progress "4 of 12" (right)
- **Progress bar:** Thin bar showing percentage through current round
- **Card stack:** Current card prominently displayed, hint of next card behind
- **Card content:** Title (bold) and description (2-3 lines)
- **Swipe gestures:**
  - **Swipe right** → green flash + "👍 Like" overlay → card exits right
  - **Swipe left** → red flash + "👎 Nope" overlay → card exits left
  - **Swipe up** → amber flash + "🤔 Maybe" overlay → card exits upward
  - **Double-tap** → gold flash + "⭐ Love It!" overlay → card exits right with sparkle
- **Tap buttons below card stack:**
  - ✕ (red, left) — Dislike
  - ? (amber, centre-left) — Maybe
  - ♥ (green, centre-right) — Like
  - ⭐ (gold, right) — Super Like
- **Undo button** — small "↩ Undo" link, brings back last swiped card (single undo)
- **Post-dislike reason chips** (optional popover, appears briefly after a left swipe):
  - "Too generic" / "Too expensive" / "Not their style" / "Already have it" / "Not practical"
  - Auto-dismisses after 2 seconds if no tap (doesn't block the flow)
  - Tapping a reason saves it and dismisses immediately
- Each swipe triggers an **immediate save** to the database
- **Carried-forward maybe cards** display a subtle "↩ From last round" badge. Cards carried forward more than once show "Seen 2x", "Seen 3x", etc.

### 4.5 Round Summary
- **Header:** "Round X Complete" with count summary
- **Four sections:**
  - ⭐ **Super Liked** (gold) — highest priority items
  - 👍 **Liked** (green) — good items
  - 🤔 **Maybe** (amber) — with note: "These will carry forward to the next round"
  - 👎 **Passed** (red) — rejected items, with reason chips shown if provided
- **Refinement prompt** text area (pre-filled, fully editable)
- **Two buttons:**
  - "I'm Done" (secondary)
  - "Refine & Next Round →" (primary)

### 4.6 Session Detail / Timeline
- Session title (editable) and original prompt at top
- Vertical timeline showing each round as a node
- Tap a round → expands to show all cards with their swipe status
- Latest round highlighted
- If in-progress: **"Continue Swiping"** button
- **"Share for Comparison"** button (generates collaborative link)
- **"Export"** button

### 4.7 Comparison View (Collaborative)
- Side-by-side or merged view showing both participants' swipes
- **Matches** (both liked/super-liked) highlighted prominently at top
- **One liked, one maybe** shown as "almost matches"
- **Conflicts** (one liked, one disliked) shown for discussion
- **Both disliked** hidden by default (expandable)

### 4.8 Done Screen
- Full list of super-liked and liked items across all rounds, numbered
- Deduplicated: if a card was carried forward and swiped in a later round, show only the final swipe status. Deduplicate via `source_card_id`.
- Ordered: super-liked first, then liked. Within each group, ordered by round (latest first), then sort_order.
- Export options: clipboard, PDF, share link
- "Dashboard" and "New Session" buttons

### 4.9 Settings
- **LLM Providers:**
  - Add / edit / remove providers
  - Fields: Name, Provider type (OpenAI-compatible / Anthropic / Ollama / Custom), API endpoint URL, API key (encrypted), Model name
  - "Test Connection" button
  - Set default provider
- **Defaults:**
  - Cards per round (slider, 5–20, default 10)
  - Enable/disable dislike reasons (default: enabled)
  - Enable/disable prompt enhancement (default: enabled)
- **Preference Profile:**
  - Auto-generated from swipe history across sessions
  - Editable by user — freeform text area for manual context
  - Toggle: "Include preferences in new session prompts" (default: on)
  - "Reset preferences" button
- **System prompt template** — advanced setting

### 4.10 Preference Profile (Detail)
The preference profile builds over time from swipe behaviour:
- **Auto-extracted patterns:** "Tends to prefer experiences over physical items", "Typical budget range: £25-75", "Dislikes generic/mass-produced suggestions"
- **User-editable context:** freeform text where the user can add permanent context like "My wife is called Jess, she loves photography and hiking", "We live in Essex", "I prefer sustainable/eco-friendly options"
- **How it's used:** The preference profile is appended to the system prompt for every new session, giving the LLM a head start on personalisation
- **Auto-update mechanism:** After each completed session, the app sends the session's like/dislike/reason data to the LLM with a prompt: "Update this preference profile based on the following session data. Only add patterns that are clearly consistent across multiple data points." The user is shown the proposed changes and can accept/reject them.

---

## 5. Data Model

### sessions
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| title | string | Auto-generated: first 50 characters of the prompt, truncated at nearest word boundary, with "…" appended if truncated. Editable by user. |
| initial_prompt | text | The user's original request |
| enhanced_prompt | text (nullable) | LLM-enhanced version if used |
| context_answers | json (nullable) | Answers from context cards step |
| status | enum | `active`, `completed` |
| llm_provider_id | FK (nullable) | Which provider was used |
| cards_per_round | integer | Default 10 |
| created_at | timestamp | |
| updated_at | timestamp | |

### rounds
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| session_id | FK | Parent session |
| round_number | integer | Sequential within session |
| refinement_prompt | text (nullable) | Custom prompt for this round (null for round 1) |
| llm_raw_response | text | Full LLM response for debugging/replay |
| status | enum | `generating`, `in_progress`, `completed` |
| created_at | timestamp | |

### cards
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| round_id | FK | Parent round |
| title | string | Card headline |
| description | text | Card body text |
| sort_order | integer | Display order within round |
| status | enum | `pending`, `liked`, `disliked`, `maybe`, `super_liked` |
| dislike_reason | string (nullable) | Optional reason chip value |
| carried_forward | boolean | Default false. True if this was a maybe from a previous round |
| source_card_id | UUID (nullable) | If carried forward, the original card ID |
| swiped_at | timestamp (nullable) | Null until swiped |

### llm_providers
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| name | string | Display name (e.g., "Claude API", "Local Ollama") |
| type | string | Provider driver: `openai`, `anthropic`, `ollama`, `custom`. Determines which provider class the factory instantiates. `openai` covers all OpenAI-compatible APIs (OpenAI, Together, Groq, LM Studio). `ollama` is a convenience alias that also uses the OpenAI-compatible provider. `custom` uses OpenAI-compatible format with no assumptions. |
| endpoint_url | string | API base URL |
| api_key | string (encrypted) | Encrypted at rest via Laravel Crypt. May be empty for local providers (e.g., Ollama). |
| model | string | Model identifier |
| is_default | boolean | Only one provider should be default at a time. Setting a new default must unset the previous one. |
| created_at | timestamp | |

### export_links
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| session_id | FK | |
| token | string (unique) | Random public share token |
| type | enum | `readonly`, `collaborative` |
| expires_at | timestamp (nullable) | Optional expiry |
| created_at | timestamp | |

### collaborative_participants
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| session_id | FK | The shared session |
| participant_token | string (unique) | Identifies this participant (cookie-based) |
| display_name | string | Self-assigned name (e.g., "Sam", "Jess") |
| created_at | timestamp | |

### collaborative_swipes
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| card_id | FK | The card being swiped |
| participant_id | FK | Who swiped |
| status | enum | `liked`, `disliked`, `maybe`, `super_liked` |
| dislike_reason | string (nullable) | |
| swiped_at | timestamp | |

### user_preferences
| Field | Type | Notes |
|-------|------|-------|
| id | UUID | Primary key |
| auto_profile | text (nullable) | LLM-generated preference summary from swipe history |
| manual_context | text (nullable) | User-written freeform context |
| include_in_prompts | boolean | Default true |
| updated_at | timestamp | |

### Timestamp Convention
All tables use Laravel's standard `$table->timestamps()` which creates both `created_at` and `updated_at`. The spec tables above list only the columns that are actively used, but the migrations should use `timestamps()` throughout for consistency. The `swiped_at` field on `cards` and `collaborative_swipes` is an additional timestamp beyond the standard pair.

### Carried-Forward Card Count
When generating a new round, the LLM is asked to generate exactly `cards_per_round` **new** suggestions. Carried-forward maybe cards are added on top of this, so Round N may have more total cards than `cards_per_round`. For example: if `cards_per_round` is 10 and there are 3 maybes carried forward, Round 2 has 13 total cards.

---

## 6. Swipe Mechanics — Detailed Behaviour

### 6.1 Super Like (⭐)
- **Gesture:** Double-tap on card (two taps within 300ms), or tap gold ⭐ button. Single-tap on the card itself does nothing — only the buttons below trigger on single tap, to avoid conflicts with double-tap detection.
- **Visual:** Gold sparkle overlay with "⭐ Love It!" text
- **Effect:** Strongest positive signal. In refinement prompts, super-liked items are listed separately with higher weight: "The user LOVED these — generate more options in this exact direction"
- **Summary:** Shown in a gold section above regular likes
- **No limit** on super likes per round (unlike Tinder)

### 6.2 Like (👍)
- **Gesture:** Swipe right, or tap green ♥ button
- **Visual:** Green overlay with "👍 Like"
- **Effect:** Standard positive signal

### 6.3 Maybe (🤔)
- **Gesture:** Swipe up, or tap amber ? button
- **Visual:** Amber overlay with "🤔 Maybe"
- **Effect:** Card is carried forward to the next round with a "↩ From last round" badge
- **Carry-forward behaviour:**
  - Maybe cards are duplicated into the new round with `carried_forward = true`
  - Shuffled in amongst newly generated cards
  - Refinement prompt includes: "The user was undecided on these — generate alternatives that are similar but improved"
  - Can be maybe'd again (re-carried), but UI shows "Seen 2x" etc.
- **On session completion:** Remaining maybes are treated as liked (benefit of the doubt)

### 6.4 Dislike (👎)
- **Gesture:** Swipe left, or tap red ✕ button
- **Visual:** Red overlay with "👎 Nope"
- **Post-swipe reason chips** (optional, non-blocking):
  - Small popover appears at bottom of screen for ~2 seconds
  - Tappable chips: "Too generic", "Too expensive", "Not their style", "Already have it", "Not practical"
  - Tapping a chip saves the reason and dismisses
  - Auto-dismisses if ignored — never blocks the flow
  - Reasons are included in the refinement prompt for richer context

### 6.5 Undo
- Single undo only (last card)
- Restores the card to the stack and clears its swipe status
- Undo button disappears after being used (until next swipe)

---

## 7. Prompt Enhancement & Context Cards

### 7.1 Prompt Enhancement (Optional)
When the user taps "✨ Enhance Prompt":
1. The initial prompt is sent to the LLM with a meta-prompt: "Improve this brainstorming prompt by making it more specific. Suggest an enhanced version and identify 2-3 clarifying questions that would improve results."
2. The response is shown in a panel:
   - Enhanced prompt text (editable, user can accept or revert)
   - Suggested clarifying questions become the Context Cards
3. User can: Accept enhanced prompt / Edit it / Reject and keep original

### 7.2 Context Cards (Optional)
- Presented as tappable chip groups, generated from the LLM's clarifying questions
- Example for "gift ideas for my wife":
  - "What's your budget?" → Under £25 / £25-50 / £50-100 / £100+
  - "What's the occasion?" → Birthday / Christmas / Anniversary / Just because / No occasion
  - "What does she already have plenty of?" → [freeform short text]
- User can skip any or all
- Answers are appended to the final prompt sent for card generation
- Total flow time: ~15 seconds extra for significantly better results

---

## 8. Preference Profile — Detailed Behaviour

### 8.1 Structure
The preference profile has two parts:
- **Auto-generated patterns** — extracted by the LLM from swipe history
- **Manual context** — written by the user directly

### 8.2 Auto-Update Flow
After each completed session:
1. App compiles session data: all super-liked/liked items, disliked items with reasons, the original prompt, and any context answers
2. Sends to LLM with current preference profile and prompt: "Based on this new session data, suggest updates to the preference profile. Only add patterns that are clearly consistent. Return the updated profile and a summary of what changed."
3. User sees a diff-style view: "Suggested updates: Added 'Prefers experiences over physical gifts'. Added 'Typical budget: £25-75'. No changes to existing patterns."
4. User can accept all, reject all, or cherry-pick individual updates

### 8.3 Usage in New Sessions
When `include_in_prompts` is enabled, the preference profile is appended to the system prompt:
```
User Preference Profile:
{auto_profile}

Additional Context:
{manual_context}

Use these preferences to tailor suggestions, but don't be overly constrained by them — 
the user may want something different for this specific session.
```

---

## 9. Collaborative Sessions — Detailed Behaviour

### 9.1 How It Works (Self-Hosted Context)
Since the app is self-hosted, collaboration works on the same instance:

1. **User A** creates a session and swipes through Round 1 as normal
2. On the session detail screen, User A taps **"Share for Comparison"**
3. A link is generated (e.g., `http://your-server:8080/collab/abc123def`)
4. **User B** opens the link on their phone/laptop (same network or exposed URL)
5. User B enters their name (stored in a cookie, no account needed)
6. User B sees the **same cards from Round 1** and swipes independently
7. Either user can then view the **Comparison screen**

### 9.2 Comparison View Logic
| User A | User B | Result |
|--------|--------|--------|
| Super Like | Super Like | ⭐ **Perfect Match** |
| Super Like | Like | 💚 **Strong Match** |
| Like | Like | 💚 **Match** |
| Like | Maybe | 🤔 **Likely** |
| Maybe | Maybe | 🤔 **Both Unsure** |
| Like | Dislike | ⚡ **Conflict** |
| Super Like | Dislike | ⚡ **Strong Conflict** |
| Dislike | Dislike | Hidden (expandable) |

### 9.3 Limitations
- Collaboration is on Round 1 cards only (simplifies the UX considerably)
- The "Share for Comparison" button is only available once Round 1 is completed (all cards swiped). It is hidden/disabled while Round 1 is still in progress.
- User B doesn't refine — they just swipe on the existing cards
- The comparison is view-only (no further swiping needed)
- No auth — participant identity is cookie-based + self-assigned name
- Limited to 2 participants for comparison (the session owner + one collaborator). The data model supports N participants, but the comparison view is designed for two-way comparison.

---

## 10. LLM Integration

### Provider Abstraction

| Provider | Endpoint | Notes |
|----------|----------|-------|
| Claude (Anthropic) | `https://api.anthropic.com/v1/messages` | Adapter translates to/from Anthropic format |
| OpenAI | `https://api.openai.com/v1/chat/completions` | Native support |
| Ollama (local) | `http://localhost:11434/v1/chat/completions` | OpenAI-compatible |
| LM Studio | `http://localhost:1234/v1/chat/completions` | OpenAI-compatible |
| Together AI | `https://api.together.xyz/v1/chat/completions` | OpenAI-compatible |
| Groq | `https://api.groq.com/openai/v1/chat/completions` | OpenAI-compatible |

### Prompt Strategy

**Round 1 — System Prompt:**
```
You are a brainstorming assistant. The user will describe what they're looking for.
Generate exactly {cards_per_round} distinct suggestions.

{preference_profile_block}

Respond ONLY with valid JSON, no preamble or markdown:
{
  "suggestions": [
    {
      "title": "Brief, catchy title (max 60 characters)",
      "description": "2-3 sentence description with specific, actionable details"
    }
  ]
}

Rules:
- Make each suggestion meaningfully different from the others
- Be specific and actionable, not generic
- Tailor suggestions to the context and constraints the user provides
- Do not number the suggestions
```

**Round 2+ — Refinement Prompt:**
```
The user is iteratively refining their preferences. Here is their feedback:

SUPER LIKED (the user LOVED these — generate more in this exact direction):
{super_liked_items_as_json}

LIKED (generate more like these):
{liked_items_as_json}

DISLIKED (avoid anything similar):
{disliked_items_with_reasons_as_json}

UNDECIDED (generate improved alternatives to these):
{maybe_items_as_json}

User's additional guidance: "{custom_refinement_prompt}"

Generate exactly {cards_per_round} NEW suggestions. Do not repeat any previous suggestion.
Learn from the patterns — especially weight the super-liked items heavily.

Respond ONLY with valid JSON, no preamble or markdown:
{
  "suggestions": [
    {
      "title": "Brief, catchy title (max 60 characters)",
      "description": "2-3 sentence description with specific, actionable details"
    }
  ]
}
```

**Prompt Enhancement Meta-Prompt:**
```
The user wants to brainstorm ideas. They've written this initial prompt:
"{user_prompt}"

Please:
1. Rewrite the prompt to be more specific and likely to generate better results
2. Suggest 2-3 quick clarifying questions with multiple-choice answers that would help

Respond ONLY with valid JSON:
{
  "enhanced_prompt": "The improved prompt text",
  "questions": [
    {
      "question": "What's your budget?",
      "options": ["Under £25", "£25-50", "£50-100", "£100+"]
    }
  ]
}
```

**Preference Profile Update Prompt:**
```
Here is the user's current preference profile:
{current_profile}

Here is data from their latest completed session:
- Prompt: "{session_prompt}"
- Super Liked: {super_liked}
- Liked: {liked}
- Disliked (with reasons): {disliked_with_reasons}

Based on this session data, suggest updates to the preference profile.
Only add patterns that seem clearly consistent. Be concise.

Respond ONLY with valid JSON:
{
  "updated_profile": "The full updated profile text",
  "changes": ["Added: prefers experiences over physical gifts", "Updated: budget range now £25-100"]
}
```

### Response Format Variants
The LLM response parser must handle three distinct response schemas:

1. **Suggestions** (Round 1 and refinement): `{"suggestions": [{"title": "...", "description": "..."}]}`
2. **Prompt enhancement**: `{"enhanced_prompt": "...", "questions": [{"question": "...", "options": ["..."]}]}`
3. **Preference update**: `{"updated_profile": "...", "changes": ["..."]}`

For each schema, the parser must handle the same recovery strategies: clean JSON, markdown-wrapped, preamble text, missing wrapper, etc. (See CLAUDE.md for the full 7-case list.)

### Error Handling
- Invalid JSON from LLM → attempt to extract JSON from response (strip markdown fences, try all recovery strategies). If all fail, show error to user with the option to retry.
- Zero suggestions returned → show "No suggestions generated" error with retry option. Do not create an empty round.
- Fewer/more items than requested → accept what's returned, log warning. Truncate to `cards_per_round` if more.
- API call failure → show error with "Retry" button, preserve all session state. Display a user-friendly message, not the raw error.
- Invalid API key → clear error directing user to Settings
- Timeout → 30-second timeout with retry option
- All cards disliked in a round → refinement prompt should note this and suggest the user consider adjusting their original prompt. Show a gentle UI hint: "No matches this round — consider refining your prompt."

### Edge Cases
- **Session deletion**: Users can delete sessions from the dashboard. Swipe-to-delete or a delete button on the session card. Confirm before deleting. Cascade-deletes all rounds, cards, export links, and collaborative data.
- **Dashboard pagination**: When the session list exceeds 20 items, paginate. Show 20 sessions per page with "Load more" or infinite scroll.
- **Export link expiry**: When set, expired links show a "This link has expired" message. Default: no expiry. Configurable per-link in future.
- **Concurrent tabs**: If the same session is open in multiple browser tabs, each tab operates independently. The last write wins. No real-time sync between tabs.
- **Cards with missing fields**: If an LLM response includes a suggestion with a missing `title` or `description`, fill the missing field with a placeholder ("Untitled" / "No description provided") rather than dropping the card.

---

## 11. Technical Architecture

### Stack
- **Backend:** Laravel 11+ (PHP 8.3)
- **Frontend interactions:** Livewire 3 + Alpine.js
- **Swipe gestures:** Custom Alpine.js touch/mouse handler
- **Database:** SQLite (single file, zero config)
- **Styling:** Tailwind CSS
- **PDF export:** DomPDF
- **Deployment:** Docker (single container with PHP-FPM + Caddy)

### Deployment

**Docker (recommended):**
```bash
git clone https://github.com/youruser/swipedecide.git
cd swipedecide
cp .env.example .env
docker-compose up -d
# Visit http://localhost:8080
```

**Manual:**
```bash
git clone https://github.com/youruser/swipedecide.git
cd swipedecide
cp .env.example .env
composer install
npm install && npm run build
php artisan key:generate
php artisan migrate
php artisan serve
```

### Key Technical Decisions
1. **Per-swipe persistence** — each swipe fires a Livewire action that immediately writes card status to SQLite
2. **LLM calls via queued jobs** — generation dispatched as a Laravel job (database queue driver). The Livewire component uses `wire:poll` to check round status, showing a loading spinner until the job completes and updates the round status to `in_progress`. This prevents PHP-FPM worker exhaustion from long-running LLM calls (5–30 seconds).
3. **API keys encrypted at rest** — `Crypt::encryptString()` / `Crypt::decryptString()`
4. **Share links use random tokens** — not guessable
5. **No auth by default** — single-user mode. Optional `APP_PASSWORD` in `.env` for basic password gate
6. **SQLite in Docker volume** — persists across restarts, easy backup
7. **Collaborative participants identified by cookie** — no user accounts needed
8. **Preference profile stored as freeform text** — flexible, LLM-readable, user-editable

---

## 12. MVP Scope & Roadmap

### Phase 1 — Core MVP
- [ ] Dashboard with session list (in-progress / completed)
- [ ] New session with prompt entry
- [ ] Prompt template chips (6 built-in templates)
- [ ] Single LLM provider configured via `.env`
- [ ] Generate cards from LLM response (JSON parsing with error recovery)
- [ ] Tinder-style swipe interface (right=like, left=dislike, up=maybe, double-tap=super-like)
- [ ] Tap button alternatives for all four actions
- [ ] Per-card persistence (survive refresh mid-round)
- [ ] Round summary with super-liked/liked/maybe/disliked split
- [ ] Maybe items carry forward to next round with badge
- [ ] Custom refinement prompt between rounds
- [ ] Resume mid-round from exact card position
- [ ] Review past rounds and swipe decisions
- [ ] Session complete screen with all liked items
- [ ] Copy to clipboard export
- [ ] Docker deployment with docker-compose
- [ ] README with setup instructions

### Phase 2 — Enhanced UX
- [ ] Prompt enhancement ("Enhance Prompt" button + LLM rewrite)
- [ ] Context cards (optional clarifying questions before generation)
- [ ] Dislike reason chips (optional, non-blocking post-swipe)
- [ ] Multiple LLM providers via Settings UI with test connection
- [ ] Undo last swipe
- [ ] PDF export (DomPDF)
- [ ] Shareable read-only link (token-based)
- [ ] Session title editing
- [ ] Swipe animations polish
- [ ] "Seen Nx" badge on re-carried maybe cards
- [ ] Optional basic auth password gate via `.env`

### Phase 3 — Preferences & Collaboration
- [ ] Preference profile (auto-generated from swipe history)
- [ ] Manual preference context (user-editable)
- [ ] Post-session preference update flow (accept/reject changes)
- [ ] Preferences included in new session system prompts
- [ ] Collaborative sessions (share link, independent swiping)
- [ ] Comparison view (matches, conflicts, one-sided)
- [ ] Participant name entry (cookie-based)

### Future Ideas (Captured, Not Planned)
- Card comparison/tournament mode for final few items
- Community prompt template sharing (JSON import/export)
- Action integrations (Amazon search links, WhatsApp share, calendar)
- PWA/offline support for reviewing past sessions
- Multi-user auth (Laravel Breeze) for hosted version
- Hosted freemium SaaS version
- White-label/embed API for third-party apps

---

## 13. Design Principles

1. **One-hand mobile use** — the entire swiping experience should be operable with a single thumb
2. **Zero-config start** — `.env` file and `docker-compose up` should be all that's needed
3. **Data safety** — every interaction is persisted immediately; no user data lost to refresh/crash
4. **Non-blocking optional features** — prompt enhancement, context cards, and dislike reasons are all optional and never slow down the core flow
5. **LLM-agnostic** — never tie the product to a single AI provider
6. **Open by default** — MIT licence, clear docs, easy to fork and extend
7. **Progressive intelligence** — the app gets smarter with use via the preference profile
