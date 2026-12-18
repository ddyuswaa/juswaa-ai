# Decisions log (overnight/polish)

All decisions made without asking. Each entry has a reason and how to undo it.

## Baseline
- **Working branch:** `overnight/polish` created from `main` (`0d8c9ae`) with the uncommitted Settings/theme work from the prior chat carried over and committed as the baseline.
  - Undo: `git checkout main` (nothing on `main` was changed).
- **PHP runtime:** Git Bash does not find `php` on PATH. Use `/c/Users/Admin/.config/herd/bin/php84/php.exe` (PHP 8.4.16). XAMPP PHP is 8.2 and too old for Laravel 13.
  - Undo: nothing changed on the system.
- **Baseline failure:** `tests/Feature/ExampleTest.php` hit `/` without migrations (`no such table: conversations`). It now uses `RefreshDatabase` and checks the redirect.
  - Undo: `git revert <commit>`.
- **Missing exception class:** `ClaudeService` referenced `App\Exceptions\AiServiceException`, but `app/Exceptions` did not exist. Added a `RuntimeException` subclass that carries only user-safe messages.
  - Undo: remove `app/Exceptions/AiServiceException.php`.

## Safety
- **Ownership column:** added nullable `owner_id` (FK to users, cascade delete) on `conversations` instead of rewriting the legacy `user_id` UUID column. Reason: only additive migrations are auto-approved and SQLite column rewrites are risky. `Conversation::booted()` still fills the legacy `user_id` UUID so old databases stay valid. Old guest rows stay with `owner_id = null` and are hidden.
  - Undo: `git revert` the safety commit, or add a migration dropping `owner_id`.
- **Daily limit storage:** added `daily_messages_used` and `daily_messages_date` to `users`; the count resets when the date changes. A message counts only after a successful AI reply. Per-minute limit uses Laravel's rate limiter keyed by user id (`AI_PER_MINUTE_LIMIT`, default 10).
  - Undo: revert the migration and the Chat methods `hasReachedDailyLimit` / `recordDailyMessage`.
- **Invite-only registration:** `REGISTRATION_INVITE_CODE` is read through `config('services.registration.invite_code')`. Empty config closes registration. `.env.example` uses the placeholder `change-me`. Existing `RegistrationTest` now sets the code in config.
  - Undo: remove the check in `register.blade.php`.
- **Login/register redirect:** both now land on `/chats` instead of the separate Breeze dashboard, matching the previous chat request for a Claude-like single chat UI. `/dashboard` still exists so Breeze tests and routes keep working.
  - Undo: change the redirect target back to `route('dashboard')`.
- **Export route added:** `GET /chats/{conversation}/export` returns Markdown with an ownership check, so the "cannot export another user's chat" test covers a real endpoint. Linked from the chat header.
  - Undo: remove the route, the header link, and the export tests.
- **Error retry flag:** `Chat` keeps `canRetry` so "Try again" only shows for AI failures, not for rate-limit messages.
  - Undo: remove the property and show the button whenever `$error` is set.

## Reliability, theme, and UI
- **Two-step send:** `send()` saves the user message and dispatches `message-sent`; the Blade root listens and calls `getReply()`. The question shows at once and "Thinking…" shows during the second request. `regenerate()` deletes only the newest assistant reply and calls `getReply()`.
  - Undo: call `getReply()` at the end of `send()` and remove the Alpine listener.
- **Theme toggle persistence:** the toggle saves to `localStorage` and, for signed-in users, POSTs to `/theme` so the database value stays in sync. `theme-script` keeps an in-memory account theme during Livewire navigation, so navigation never flips back. Invalid values return 422.
  - Undo: remove `theme.update` route and the fetch block in `theme-toggle.blade.php`.
- **Settings theme sync:** Alpine `init()` copies the active theme into the entangled `selectedTheme`, so the highlighted option and the value Livewire saves match even when the user has no saved theme and the system prefers dark.
  - Undo: remove the `init()` block in `custom-instructions.blade.php`.
- **UI pass:** Breeze gray/indigo classes replaced with the stone palette; focus-visible outline added globally; sidebar rename/delete buttons are always visible on touch; message placeholder now uses readable contrast; branding is `Juswaa AI` in layouts, login/register, sidebar, settings, and navigation.
  - Undo: revert the UI commit.
- **Markdown code background:** `.md code` uses theme CSS variables instead of fixed colors so it matches Midnight/Forest/Plum/Ember.
  - Undo: revert `chat.blade.php` style block.

## Docs and deployment prep
- **Dockerfile** is a multi-stage draft (Node assets, Composer vendor, PHP 8.4 CLI with pdo_sqlite/pdo_mysql). It is not built or deployed. `CMD` runs `migrate --force` then `artisan serve` on port 8000 for simplicity.
  - Undo: delete `Dockerfile`.
- **GitHub Actions workflow** runs tests, build, and Pint on push to `main` and pull requests. It has no deploy step and has not been pushed or triggered.
  - Undo: delete `.github/workflows/tests.yml`.
- **Static demo** is one self-contained file at `docs-demo/index.html`. It uses fixed replies and no network calls. Not published.
  - Undo: delete `docs-demo/index.html`.
- **README** replaces the default Laravel README and uses screenshot placeholders in `docs/screenshots/` (images not yet captured).
  - Undo: `git checkout main -- README.md`.
- **`.gitignore`** now ignores runtime storage folders, logs, and local `.env.local`; `.env.example` stays tracked.
  - Undo: `git checkout <commit>^ -- .gitignore`.
