# OTP Verify – Secure Real-Time Authentication System

A PHP 8+ / MySQL authentication application with email and SMS OTP verification, registration, login, resend controls, expiry, attempt limits, CSRF protection, password hashing, and session hardening.

## Quick start (XAMPP on Windows)

1. Install/start **Apache** and **MySQL** in XAMPP.
2. Copy this folder to `C:\xampp\htdocs\otp-verify`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin` and import `database/schema.sql`.
4. Copy `.env.example` to `.env`. The defaults work locally in **demo delivery mode**.
5. Visit `http://localhost/otp-verify/public/`.
6. Register with an email address and phone number. In demo mode, the OTP is shown on the page and also written to `storage/otp.log`.
7. Verify the OTP, then log in.

## Email/SMS delivery

Demo mode is intentionally the default so the project runs without paid third-party accounts.

For real email:
- Set `MAIL_MODE=smtp` and configure SMTP host, port, username, password, encryption, and sender in `.env`.
- Gmail requires a Google App Password (with 2-Step Verification enabled); do not use your normal Gmail password.
- Install dependencies from this directory with `composer install` to use PHPMailer.

For real SMS:
- Set `SMS_MODE=msg91` and configure `MSG91_AUTH_KEY`, `MSG91_TEMPLATE_ID`, and `MSG91_SENDER_ID` in `.env`.
- Configure the approved MSG91 template to match the OTP message. Provider account, template approval, regional rules, and charges apply.

Never paste API keys/passwords into source control or chat. Keep `.env` private. `.env` is excluded by `.gitignore`.

## Configuration

Important settings in `.env`:
- `APP_URL`: base URL used for links (example `http://localhost/otp-verify/public`)
- `OTP_TTL_SECONDS`: OTP lifetime (default 300 seconds)
- `OTP_MAX_ATTEMPTS`: maximum wrong attempts (default 5)
- `OTP_RESEND_COOLDOWN`: minimum seconds between sends (default 60)
- `OTP_DAILY_LIMIT`: maximum OTP sends per user per day (default 10)
- `DEMO_SHOW_OTP`: show the OTP in the browser only in demo mode (default true)

## Security notes

- Passwords use PHP `password_hash()` / `password_verify()`; unverified email accounts cannot log in.
- OTPs are generated with `random_int()` and stored as password hashes.
- OTPs expire and are single-use; wrong attempts and resend frequency are limited.
- PDO prepared statements, output escaping, CSRF tokens, session ID regeneration, and basic security headers are used.
- This is an educational portfolio project, not a production identity platform. Before production use, add HTTPS, robust audit logging, monitoring, email/phone ownership checks, CAPTCHA/risk controls, deployment secrets management, backups, and provider webhook/delivery handling.

## Test checklist

See `docs/TESTING.md`. PHP lint and basic source checks can be run with:
```bash
php -v
find app public -name "*.php" -print0 | xargs -0 -n1 php -l
```
On Windows PowerShell:
```powershell
Get-ChildItem app,public -Filter *.php -Recurse | ForEach-Object { php -l $_.FullName }
```
