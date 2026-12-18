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
