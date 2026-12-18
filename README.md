# Juswaa AI

Juswaa AI is a personal AI chat app built with Laravel, Livewire, and Tailwind CSS. You sign in, keep separate chats, pick how the AI replies, and switch between light and colored dark themes.

## Features

- **Chats with history:** each user has their own conversations. Rename, delete (with confirmation), and export any chat as Markdown.
- **Fast feel:** the question appears as soon as you press Enter, then a "Thinking…" indicator shows while the reply loads. Failed replies show a friendly message with a **Try again** button.
- **Markdown replies:** rendered safely (raw HTML is stripped, unsafe links are disabled). Copy any reply, or regenerate only the newest reply.
- **Keyboard friendly:** Enter sends, Shift+Enter adds a line, and Korean/IME composition does not send early.
- **Settings:** choose tone, reply language, and custom instructions. Saved per user and sent to the AI as a system prompt.
- **Themes:** Light, Dark, Midnight, Forest, Plum, and Ember. Themes persist across chats, refreshes, and Livewire navigation with no flash of the wrong theme. Theme values are checked against a whitelist.
- **Limits:** a per-user daily message limit stored in the database, plus a per-minute send rate limit.
- **Invite-only registration:** new accounts need an invite code from config.
- **Responsive:** works on a 375px phone (sidebar becomes a slide-out menu) and on desktop.

## Screenshots

> Placeholder paths. Take these screenshots and save them in `docs/screenshots/` before publishing the portfolio demo.

- `docs/screenshots/chat-light.png` — chat view, light theme, with a user question and an AI reply.
- `docs/screenshots/chat-dark.png` — the same chat in Dark theme (or one of the color themes).
- `docs/screenshots/settings.png` — Settings page showing tone, language, custom instructions, and the theme picker.
- `docs/screenshots/mobile.png` — 375px-wide phone view with the sidebar menu open.
- `docs/screenshots/login.png` — login page with Juswaa AI branding.

```md
![Chat in light theme](docs/screenshots/chat-light.png)
![Chat in dark theme](docs/screenshots/chat-dark.png)
![Settings page](docs/screenshots/settings.png)
![Mobile view](docs/screenshots/mobile.png)
```

A static, scripted demo page (no API calls, no keys) is in `docs-demo/index.html`.

## Tech stack

- Laravel 13, PHP 8.4
- Livewire 3 + Volt (single-file components)
- Breeze auth scaffolding
- Tailwind CSS 3 with `@tailwindcss/forms` and the `stone` palette (CSS variables for themes)
- SQLite locally; MySQL or Postgres in production
- PHPUnit (not Pest)
- Vite 8 for assets

## Local setup (PowerShell)

Requirements: PHP 8.4+, Composer, Node.js 20+, and a SQLite PHP extension.

```powershell
git clone https://github.com/ddyuswaa/juswaa-ai.git
cd juswaa-ai

composer install
Copy-Item .env.example .env
php artisan key:generate

# Edit .env (see "Environment variables" below), then:
New-Item -ItemType File -Force database\database.sqlite
php artisan migrate
npm install
npm run build

php artisan serve
```

Open `http://127.0.0.1:8000`. Create the first account on `/register` with the invite code you set in `.env`.

## Environment variables (names only)

Never commit real values. `.env.example` has safe placeholders only.

| Name | Purpose |
| --- | --- |
| `APP_NAME` | App name shown in branding (`Juswaa AI`) |
| `APP_ENV` | `local` or `production` |
| `APP_KEY` | Laravel encryption key |
| `APP_DEBUG` | `false` in production |
| `APP_URL` | Public URL |
| `DB_CONNECTION` | `sqlite` locally, `mysql`/`pgsql` in production |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection (when not using SQLite) |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Laravel drivers |
| `AI_BASE_URL` | OpenAI-compatible base URL for the AI provider |
| `AI_API_KEY` | AI provider key (may be empty for local models) |
| `AI_MODEL` | Model name |
| `AI_DAILY_LIMIT` | Messages per user per day (default 20) |
| `AI_PER_MINUTE_LIMIT` | Sends per user per minute (default 10) |
| `REGISTRATION_INVITE_CODE` | Invite code for registration; empty closes registration |
| `MAIL_*` | Mail settings for password reset |

## How to run tests

Tests use PHPUnit and never call the real AI API (`Http::fake` and mocks are used).

```powershell
php artisan test --compact
# or a single file
php artisan test --compact tests/Feature/SafetyAndOwnershipTest.php
```

Format PHP code with Pint:

```powershell
vendor\bin\pint --dirty --format agent
```

## Scalability notes

- **Synchronous AI call:** `ClaudeService::chat()` runs inside the Livewire request. A slow provider keeps that request open (35s per attempt, up to 3 tries). This is fine for a personal app, but it ties up a PHP worker under load.
- **SQLite vs production DB:** SQLite is great locally. In production use MySQL or Postgres so concurrent writes (messages, daily counters, sessions) do not lock the file.
- **Daily counters:** stored on the `users` table (`daily_messages_used`, `daily_messages_date`). Under heavy parallel sends, use a transaction or atomic increment to avoid lost counts.
- **History trimming:** only the last 30 messages are sent to the AI, and the history always starts with a user message. This caps prompt size and cost. If you add summarization later, keep the same boundary.
- **Next step — queue:** move `getReply()` to a queued job and poll or broadcast the result, so the web request returns at once.
- **Next step — streaming:** use server-sent events or Livewire `stream()` to show tokens as they arrive instead of waiting for the full reply.
- **Next step — cache:** rate limiting already uses Laravel's cache. Use Redis or Memcached in production.

## Security notes

- All chat, profile, and settings routes require login. Guests are redirected to login.
- Every chat route and Livewire action checks ownership (`owner_id` / `auth()->id()`). Another user's chat returns 403.
- AI errors are user-safe (`App\Exceptions\AiServiceException`). Real HTTP status and a trimmed body go to the log only; raw exception text never reaches the screen.
- Markdown rendering uses `html_input => 'strip'` and `allow_unsafe_links => false`.
- Registration is invite-only and closed when `REGISTRATION_INVITE_CODE` is empty. Invite codes are compared with `hash_equals`.
- Theme, tone, language, and rule values are validated against whitelists on the server.
- Daily and per-minute limits are enforced server-side in `Chat`.
- Custom instructions are HTML-escaped and wrapped in `<user_instructions>` tags so they cannot break the system prompt.
- The AI API key stays in `.env` on the server and is never sent to the browser.
- `.env` is gitignored and must never be committed.

## Roadmap

- Streaming replies (token by token)
- Long-term memory and conversation summaries
- More settings (temperature, model choice, per-chat instructions)
- Profile improvements (avatar, passwordless login)
- File attachments (upload and read documents in a chat)
- Background jobs for long replies
