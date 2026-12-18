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
