# Needs a human (overnight/polish)

Items parked because policy says not to auto-approve them. Each has a one-line recommended action.

- **`ai-test.php` in the project root** is a tracked debug script. Recommended: `git rm ai-test.php` after confirming it is no longer needed.
- **`.env` values:** never touched. Recommended: set `APP_NAME="Juswaa AI"` and `REGISTRATION_INVITE_CODE=<your-secret>` locally and add the AI provider values you already use.
- **Dockerfile and GitHub Actions workflow are drafts:** not built, pushed, or enabled. Recommended: review `Dockerfile` and `.github/workflows/tests.yml`, then push a test branch to confirm the workflow runs.
- **Hosting choice is unverified:** options like Laravel Cloud, Forge, Railway, or Fly.io (and GitHub Pages for `docs-demo/`) were not checked. Recommended: read the official pages and confirm pricing, PHP 8.4 support, and SQLite/MySQL options before choosing.
- **Static demo not published:** `docs-demo/index.html` is ready but GitHub Pages is not enabled. Recommended: publish the `docs-demo` folder as its own Pages site after a visual check.
- **Screenshots not taken:** `README.md` lists five placeholder screenshots in `docs/screenshots/`. Recommended: run the app and capture chat light, chat dark, settings, mobile 375px, and login.
- **Old guest chats:** rows with `owner_id = null` stay in the database hidden from all users. Recommended: decide whether to keep or archive them before deploying.
- **Browser check not done:** UI changes (theme toggle, mobile sidebar, Enter/IME behavior) were covered by tests and a build only. Recommended: click through chat, settings, and themes at desktop and 375px in a browser.
- **Full test suite timing:** the suite takes about 30-35 seconds locally because of password hashing/model setup. Recommended: leave as is unless CI time becomes a problem.
