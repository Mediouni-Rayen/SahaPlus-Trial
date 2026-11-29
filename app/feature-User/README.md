# Saha+ – User module (accounts, roles, security)

Owner: **Ibrahim Kbaier** · Branch: `feature/user-management`

Every Saha+ account is managed by this module: registration, login (password or face),
password recovery, profile, and the Back Office user management for administrators.

## Features

| Area | What it does |
|---|---|
| **Registration** | Form validated in PHP *and* JavaScript, unique e-mail and phone, strong password, e-mail confirmation with a 6-digit code sent by **Gmail** |
| **Login** | E-mail + password, **Google reCAPTCHA v3**, lockout after 5 failed attempts (15 min), generic error messages (no account discovery) |
| **Face login** | Webcam recognition with **face-api.js**: only a 128-number signature is stored, never a photo; one face = one account. Registration = 5 consistent captures (averaged); login = 3 captures that must **each** match (distance ≤ 0.4), so a look-alike is refused; failed face attempts count for the lockout |
| **Password recovery** | 6-digit code by e-mail (or by **SMS / Twilio** when configured), 15-minute expiry, 5 tries max, 60 s between requests, confirmation e-mail after each change |
| **My account** | View/edit profile, change password, verify phone by SMS, set up or remove face login, recent activity, delete my account (password required) |
| **Back Office** (admin) | Dashboard with statistics and activity log, user list with search, role/status filters, sorting and pagination, add (with invitation e-mail) / view / edit / block / unblock / delete, CSV export |

## Roles and access control

| Permission | Patient | Therapist | Administrator |
|---|:-:|:-:|:-:|
| Own profile (view, edit, password, face, delete) | ✓ | ✓ | ✓ |
| Review SafeSpace recordings (used by the Record module) | | ✓ | ✓ |
| Back Office, user CRUD, activity log | | | ✓ |

- Rules are defined in one place: `config/permissions.php`, read by the User module **and** by the other modules.
- Every controller method starts with `AuthController::requireAuth()`, `requireRole()`, `requirePermission()` or `requireGuest()`.
  A wrong role gets a **403** page; a visitor is sent to the login page and back afterwards.
- The role is re-read from the database on every request: a role change or a block applies immediately.
- An admin cannot demote, block or delete himself, and the **last administrator** can never be removed.
- The other modules use the same accounts through the shared guard (see below).

## Security

| Threat | Protection |
|---|---|
| Password theft | `password_hash()` (bcrypt), automatic rehash, never stored or logged in clear |
| SQL injection | PDO prepared statements (real, not emulated); `ORDER BY` columns from a whitelist |
| XSS | Every output escaped with `e()` (`htmlspecialchars`) |
| CSRF | Secret token in every form, checked with `hash_equals()` |
| Session hijacking / fixation | `PHPSESSID` cookie HttpOnly + SameSite=Lax, strict mode, `session_regenerate_id(true)` at login, 30 min idle timeout |
| Brute force | Lockout per e-mail (5 failures) and per IP (20), reCAPTCHA v3 on public forms, limited code attempts |
| Code guessing / reuse | Codes stored as SHA-256 hashes, single use, expire after 15 min |
| XSS (second barrier) | `Content-Security-Policy`: scripts only from this site, jsDelivr and Google reCAPTCHA; no inline script |
| Clickjacking & co. | Headers `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy` |
| Privilege escalation | Role forced to `patient` at registration, role re-read from the database on every request |
| CSV injection | Cells starting with `= + - @` are neutralised in the export |
| Secrets on GitHub | Passwords and API keys only in `config/app.local.php`, ignored by Git |

## Architecture (MVC – as in the workshop "Sessions et Sécurité PHP")

| Layer | Role in this module |
|---|---|
| **Model** (`app/Models`) | ONE piece of data: private attributes, getters/setters, `fromArray()`. **No SQL.** |
| **Controller** (`app/Controllers`) | ALL the logic: prepared SQL queries, `password_hash()`, validation, sessions, CSRF, roles |
| **View** (`app/Views`) | Only HTML with the variables given by the controller, every value escaped with `e()` |

```
feature-User/
├── index.php                 # single entry point: security headers, session, routing (?page=...)
├── config/
│   ├── database.php          # Database::getConnexion() – PDO singleton
│   ├── permissions.php       # permission => roles (shared with the other modules)
│   ├── app.php               # default settings
│   └── app.local.php         # PRIVATE: passwords and API keys (ignored by Git)
├── app/
│   ├── routes.php            # page => [Controller, method]
│   ├── helpers.php           # e(), url(), redirect(), old(), error_for(), phone_display()...
│   ├── Models/               # User, UserToken, LoginAttempt, ActivityLog
│   ├── Controllers/
│   │   ├── Controller.php    # render(), verifyCsrf() + shared SQL (users, codes, activity log, login attempts)
│   │   ├── Front/            # AuthController (login, roles, register), Password, Profile, Face, Module
│   │   └── Back/             # Dashboard, UserAdmin (CRUD, search, export)
│   ├── Core/                 # tools used by the controllers: Session, Csrf, Validator, Mailer (Gmail SMTP),
│   │                         # Sms (Twilio), Recaptcha, FaceMatcher, Notifier, Config, Logger
│   └── Views/                # layouts/ (auth, front, back), partials/, pages/, emails/, errors/
├── assets/                   # user.css, validation.js, recaptcha.js, face.js
├── database/                 # user.sql + install.php
├── storage/logs/             # mail / sms / recaptcha logs (ignored by Git)
└── tools/check_services.php  # checks DB, Gmail, reCAPTCHA, Twilio
```

A request: `index.php?page=login` → `routes.php` → `AuthController::login()` (validation, SQL, `password_verify()`, session)
→ `render('auth/login')` → the view is placed in `layouts/auth.php`.

## Using the accounts in another module

`app/shared/auth/guard.php` gives every module the same login and roles:

```php
require_once __DIR__ . '/../shared/auth/guard.php';
saha_session_start();                          // instead of session_start()
saha_require_role('admin');                    // Back Office page -> login page or 403
saha_require_permission('recordings.review');  // e.g. SafeSpace: therapists and admins
$me = saha_current_user();                     // null or ['id', 'first_name', 'last_name', 'email', 'role']
```

Already used by **Medical Map** and **AI Assistant** (Back Office pages) and by **SafeSpace** (every page:
patients record and follow their sessions, `recordings.review` lets therapists and admins answer them).
A module that needs a user (donor, patient...) stores `saha_current_user()['id']`, i.e. the `id` of the table `user`.

## Database

Tables (database `saha_plus`): `user`, `user_token` (e-mail/phone/reset codes), `login_attempt`, `activity_log`.
The SafeSpace table `recording` points to `user`: `install.php` re-creates it (empty) with the accounts, and deleting
an account also deletes its SafeSpace sessions and their files.

## Installation

1. Start **Apache** and **MySQL** in XAMPP.
2. Copy `config/app.local.example.php` to `config/app.local.php` and fill in what applies to your computer
   (MySQL password, Gmail, reCAPTCHA, Twilio – see below). Empty values simply disable a service.
3. Create the tables (this resets the user tables):
   ```bash
   php app/feature-User/database/install.php
   ```
   or import `database/user.sql` in phpMyAdmin.
4. Check the services:
   ```bash
   php app/feature-User/tools/check_services.php
   ```
5. Open `http://localhost/Esprit-PW-2A8-2027-SahaPlus/app/feature-User/index.php`

### Demo accounts (password `Saha+2026!`)

| E-mail | Role |
|---|---|
| admin@sahaplus.test | Administrator |
| therapist@sahaplus.test | Therapist |
| patient@sahaplus.test | Patient |
| blocked@sahaplus.test | Blocked patient (login refused) |

### External services

| Service | Where to get the keys | Keys in `app.local.php` |
|---|---|---|
| **Gmail** | Google account → Security → 2-Step Verification → App passwords | `mail.username`, `mail.password` |
| **reCAPTCHA v3** | google.com/recaptcha/admin → type *Score based (v3)*, domain `localhost` | `recaptcha.site_key`, `recaptcha.secret_key` |
| **Twilio** (optional) | console.twilio.com → Account SID, Auth Token, phone number; enable Tunisia in *Geo permissions* | `sms.account_sid`, `sms.auth_token`, `sms.from` |

When Twilio is not configured, the SMS options are hidden and recovery works by e-mail.
On a Twilio trial account, SMS only reach the numbers verified in the Twilio console.

> ⚠️ Face login is a convenience feature: a simple webcam check can be fooled by a photo, so the password always remains available.
