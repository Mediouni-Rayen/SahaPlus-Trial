# Saha+ – Mental Health SafeSpace (Record module)

Owner: **Marame Azizi** · PHP MVC integration and connection to the Saha+ accounts: Ibrahim Kbaier

A patient records a short session (video, blurred video or voice only). The facial expressions are analysed
**in the browser** with face-api.js to give a mood overview; the patient can then send the session to a therapist,
who listens to it and writes a reply.

## Features

| Area | What it does |
|---|---|
| **Recorder** (Front Office) | 3 modes (video / blurred video / voice only), up to 3 minutes, live expression detection, mood overview, expression breakdown, mood timeline (every 10 s), wellbeing indicators, download |
| **Send to a therapist** | Choose a therapist (or "the first available therapist"), consent checkbox, upload with validation in JavaScript **and** PHP |
| **My sessions** | List of my sent sessions with their status, player, mood overview, therapist reply, delete |
| **Back Office** (therapist, admin) | Statistics, search (patient, e-mail, prompt), filters (status, mood, elevated indicators), player, reply to the patient (status becomes *Reviewed*); administrators can delete |

⚠️ The analysis looks at facial expressions only: it is **not a diagnosis**. The pages always show the emergency number 190 (SAMU).

## Accounts and access (User module)

SafeSpace uses the Saha+ accounts through `app/shared/auth/guard.php`:

| Page | Who |
|---|---|
| Recorder, My sessions | any logged-in user (otherwise: login page, then back here) |
| Back Office (`admin-recordings`) | permission `recordings.review` = therapists and administrators |
| Delete any session | administrators |
| A recording file | its patient, the therapist it was sent to (or any therapist if sent to "the first available"), administrators |

The role is re-read from the database on every request (a blocked account loses access immediately).

## Security

| Threat | Protection |
|---|---|
| Someone else's recording | Files stored in `storage/recordings/` (blocked by `.htaccess`), only sent by `recording-file` after the access check |
| Fake file | Real type read from the file content (`finfo`), only audio/video accepted, 35 MB maximum, random file name |
| Forged analysis | The server checks every number (7 expressions between 0 and 1, frames, timeline) and computes the mood and the indicators itself |
| SQL injection | PDO prepared statements (real, not emulated) |
| XSS | Every output escaped with `e()` + Content-Security-Policy (no inline script) |
| CSRF | Secret token in every form and in the upload, checked with `hash_equals()` |
| Privacy | Nothing leaves the browser before "Send"; consent required; recordings never pushed to GitHub (`.gitignore`) |

## Architecture (PHP MVC)

```text
feature-Record/
├── index.php                    # entry point: security headers, shared session, routing (?page=...)
├── config/database.php          # Database::getConnexion() – same MySQL settings as the User module
├── database/record.sql          # table `recording` (foreign keys to `user`)
├── app/
│   ├── routes.php               # page key => [Controller, method]
│   ├── helpers.php              # format_date(), format_size(), text_length()
│   ├── Models/Recording.php     # the data only: private attributes, getters/setters, fromArray(), indicator rules – no SQL
│   ├── Controllers/
│   │   ├── Controller.php       # render(), CSRF, flash messages + shared SQL (find, therapists, delete, access rule)
│   │   ├── Front/RecordController.php   # recorder, upload + validation, my sessions, file streaming
│   │   └── Back/ReviewController.php    # list + statistics + filters, review and reply, delete
│   └── Views/                   # layouts (shared Saha+ theme), pages/front, pages/back, partials/summary.php
├── assets/
│   ├── js/record.js             # recorder + expression analysis + upload (face-api.js)
│   ├── js/forms.js              # delete confirmation, reply validation
│   └── css/record.css
└── storage/recordings/          # the audio / video files (private, ignored by Git)
```

## Installation

1. Start **Apache** and **MySQL** in XAMPP.
2. Install the accounts first: `php app/feature-User/database/install.php` (this also creates the SafeSpace table),
   or in phpMyAdmin import `app/feature-User/database/user.sql`, then `app/feature-Record/database/record.sql`.
3. Open `http://localhost/Esprit-PW-2A8-2027-SahaPlus/app/feature-Record/index.php` and log in
   (demo accounts: `patient@sahaplus.test`, `therapist@sahaplus.test`, `admin@sahaplus.test`, password `Saha+2026!`).

The camera works on `http://localhost` (browsers allow it there) and needs an internet connection for face-api.js.
On Linux, the folder `storage/recordings/` must be writable by Apache (`chmod 777 storage/recordings`).
