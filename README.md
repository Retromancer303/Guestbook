# Guestbook

A PHP and SQLite application supporting registration, login, message posting,
search and administrator message deletion. Secure and deliberately insecure
versions demonstrate common web vulnerabilities and their mitigations.

## Requirements

- Windows with XAMPP installed (examples use `C:\xampp`)
- PHP 8.2 or later, with `PDO` and `pdo_sqlite` enabled
- Git and an editor such as VS Code
- Node.js and npm only for Playwright tests

## Setup

1. Clone this repository using its GitHub **Code** URL, then open the cloned
   folder in VS Code:

   ```powershell
   git clone <repository-url>
   cd <cloned-folder>
   ```

   Replace both placeholders with the repository URL and actual folder name.
   Alternatively, download and extract the repository ZIP.

2. Select the secure branch. The examples assume `main` is secure and
   `insecure` contains the vulnerability demonstrations. If the secure branch
   is named `secure`, use that name instead:

   ```powershell
   git branch -a
   git switch main
   ```

3. Check PHP and extensions in the VS Code terminal:

   ```powershell
   & "C:\xampp\php\php.exe" --version
   & "C:\xampp\php\php.exe" -m
   ```

   Confirm `PDO` and `pdo_sqlite` are listed. If SQLite support is missing,
   enable `extension=pdo_sqlite` in `C:\xampp\php\php.ini` by removing its
   leading semicolon, then check again.

4. Ensure the `data` folder exists and is writable. On the first application
   request, `app/database.php` creates `data/guestbook.sqlite` and the `users`,
   `messages` and `security_logs` tables. No database import, password or MySQL
   server is required. Database configuration is in `app/database.php`.

## Run locally

From the project root (the folder containing `app`, `data` and `public`):

```powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t public
```

Open http://127.0.0.1:8000/register.php and register an account.
Keep the terminal running; press **Ctrl+C** to stop. Adjust the PHP path if
XAMPP is installed elsewhere. Apache and MySQL do not need to be started.

Use the insecure version only locally with fictional data. Separate clones
should have separate databases: switching branches does not switch an ignored
SQLite database, and plaintext and hashed accounts use different login logic.

## Administrator access

Register the account first. In a second terminal, from the project root:

```powershell
& "C:\xampp\php\php.exe" scripts/make-admin.php <username>
```

Replace `<username>` with the registered username and use the exact script
filename if it differs. Log in and open http://127.0.0.1:8000/admin.php to
manage messages and review security events.

## Automated testing

Keep the secure application running. Register these fictional accounts:

| Account | Password | Role |
| --- | --- | --- |
| `pw_test` | `TestOnly!2026` | Normal user |
| `admin_test` | `admintester` | Administrator |

Promote `admin_test` with the administrator script above. Then run:

```powershell
npm ci
npx playwright install chromium
npx playwright test tests/guestbook.spec.js --project=chromium --workers=1 --reporter=html
npx playwright show-report
```

`npm ci` requires the committed `package.json` and `package-lock.json`.
Tests create fictional accounts, messages and security events. Security checks
are expected to detect failures on the deliberately insecure version. ZAP is
used separately for dynamic security scanning; preserve reports as evidence.

## Version control and planning

Keep vulnerability demonstrations on `insecure` and fixes on the secure
branch. Use descriptive commits and link GitHub Issues to the repository's
GitHub Project to track tasks, defects and their progress. Add the actual
Project link here before submission.

The repository should include `.gitignore` rules excluding local databases,
`.env` files, logs, `node_modules`, `playwright-report`, `test-results` and
`blob-report`. Keep `data/.gitkeep` so the empty database folder is retained.
Commit source code, tests, Playwright configuration and npm manifests.

## Troubleshooting

- **Port 8000 already in use:** stop the other server, or choose another port
  and update the test URL accordingly.
- **Unable to open database:** check the `data` folder exists and is writable.
- **Invalid credentials:** confirm the server is running from the intended
  project folder and that accounts were registered in that version.
