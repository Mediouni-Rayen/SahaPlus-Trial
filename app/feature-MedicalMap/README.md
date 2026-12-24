# Saha+ – Medical Map

Module of the **Saha+** platform (PW – 2A8, Esprit School of Engineering, 2026–2027).
Owner: **Rayen Mediouni**.

The Medical Map lets a visitor find hospitals, clinics and donation centers on an interactive map, with the **specialties** they offer, and lets the users of Saha+ propose the facilities that are missing. **Its scope is Tunisia only**, across the 24 governorates.

> **Demonstration data.** Every facility delivered with this module is fictional (`is_demo = 1`). They are not real establishments and their phone numbers are empty.

## The two entities

**Facility** (hospital, clinic, donation center) and **Specialty** (Cardiology, Radiology, Emergency medicine…), linked **many-to-many**: a facility offers many specialties, a specialty is offered by many facilities. The link is the table **`facility_specialty`**.

```
facility (1) ── (0..*) facility_specialty (0..*) ── (1) specialty
```

People (patients, doctors, administrators) are **not** entities of this module: they are the shared Saha+ accounts of the User module.

## Features

**Front Office**
- **Map** of Tunisia (Leaflet): one marker per *approved* facility, search by specialty, type, governorate and city.
- **Near me**: nearest facilities first with their distance (Haversine formula in MySQL), optional *emergency service only*.
- **Facility page**: information, small map, and the specialties it offers.
- **Specialties**: all the specialties by category; each one lists the facilities that offer it (filter by governorate).
- **My proposals** (logged-in users): propose a missing facility with its specialties, follow its status, edit or delete it while it is not approved, correct a rejected one.

**Back Office (administrators)**
- **Dashboard**: key figures, proposals waiting for review, facilities per specialty, coverage analysis of the 24 governorates.
- **Facilities**: full CRUD with the **specialties offered (checkboxes)**, search and filters (type, specialty, status), location picker on a map.
- **Specialties**: full CRUD (name, category, description), search and category filter, number of facilities offering each one.
- **Moderation**: approve a proposal, or reject it with a reason shown to its author.

**Everywhere**: validation of every form in JavaScript **and** PHP, CSRF token on every form that changes data, access by role (shared Saha+ accounts).

## Business rules

The full list (simple rules, rules between the two entities, advanced rules A1–A4, and every JOIN) is in **[docs/business-rules.md](docs/business-rules.md)**.

| Advanced rule | In one sentence |
|---|---|
| A1 Moderation | Users propose, administrators approve or reject with a reason; only approved data is public; at most 5 pending proposals per user. |
| A2 Near me | Nearest facilities first (Haversine distance), within a radius, optionally for one specialty or emergency services only. |
| A3 Duplicates | A facility of the same type closer than 50 m to an existing one is refused. |
| A4 Coverage | Governorates with no facility, no emergency service or fewer than 4 specialties are flagged on the dashboard. |

## UML

| Use case diagram | Class diagram |
|---|---|
| ![Use case diagram](docs/use-case-diagram.svg) | ![Class diagram](docs/class-diagram.svg) |

Both are also in PDF in `docs/`.

## Installation

Requirements: XAMPP (PHP 8.1 or newer, MySQL/MariaDB) and an internet connection (Bootstrap, Leaflet, fonts and map tiles are loaded online).

1. Put the repository in `C:\xampp\htdocs\` (or run the PHP built-in server, see below).
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open phpMyAdmin (`http://localhost/phpmyadmin`), tab **Import**, and import, in this order:
   1. `app/feature-User/database/user.sql` – the shared Saha+ accounts (table `user` and the demo accounts);
   2. `app/feature-MedicalMap/database/medical_map.sql` – the tables `facility`, `specialty` and `facility_specialty`, demonstration data and 2 demo proposals.

   Importing `medical_map.sql` again resets these three tables only.
4. If your MySQL user is not `root` with an empty password, see **"Access denied" error** below.
5. Open the module:

| Page | `.../app/feature-MedicalMap/index.php?page=` | Who |
|---|---|---|
| Map | `map` (default) | everybody |
| Facility page | `facility&id=1` | everybody |
| Specialties | `specialties`, `specialty&id=2` | everybody |
| My proposals | `my-proposals` | logged-in users |
| Dashboard | `dashboard` | administrators |
| Facilities / Specialties | `admin-facilities` / `admin-specialties` | administrators |

Demo accounts (password in `app/feature-User/database/user.sql`): `admin@sahaplus.test` (administrator) and `patient@sahaplus.test` (patient).
A visitor who opens a protected page is sent to the login page of the User module, then back.

Without Apache, from the repository root:

```bash
php -S localhost:8000 -t app
```

then open `http://localhost:8000/feature-MedicalMap/index.php`.

### "Access denied" error

The message `Access denied for user 'root'@'localhost' (using password: NO)` means your MySQL does not accept `root` without a password. This is the usual case on Linux and macOS. Give the module its own MySQL user:

1. Open MySQL as administrator (`sudo mysql`, or `sudo /opt/lampp/bin/mysql -u root` with XAMPP on Linux) and run:

   ```sql
   CREATE USER 'saha'@'localhost' IDENTIFIED BY 'choose-a-password';
   GRANT ALL PRIVILEGES ON saha_plus.* TO 'saha'@'localhost';
   FLUSH PRIVILEGES;
   ```

2. Import the data with the same administrator access (the path is from the repository root):

   ```bash
   sudo mysql < app/feature-MedicalMap/database/medical_map.sql
   ```

3. Copy `config/database.local.example.php` to `config/database.local.php` and write the same user and password in it.

`database.local.php` is ignored by Git, so each developer keeps their own settings and no password is pushed.

## Structure (PHP MVC + OOP + PDO)

```text
feature-MedicalMap/
├── index.php                  # front controller: session, routing, access check by role
├── config/
│   ├── database.php           # MySQL settings
│   ├── map.php                # tile providers and Tunisia bounds
│   └── rules.php              # numbers of the business rules (5 pending proposals, 50 m, radius, 4 specialties…)
├── database/medical_map.sql   # tables, UNIQUE / CHECK / FOREIGN KEY constraints, demonstration data
├── app/
│   ├── routes.php             # page key => [Controller, method, public | user | admin]
│   ├── helpers.php            # is_tunisian_phone(), text_length(), rule(), format_distance()
│   ├── Models/                # the data only: private attributes, getters/setters, fromArray() – no SQL
│   │   ├── Database.php       # shared PDO connection (singleton)
│   │   ├── Facility.php       # a facility (+ its list of Specialty objects, its distance)
│   │   ├── Specialty.php      # a specialty (+ number of facilities offering it, from the LEFT JOIN)
│   │   ├── Status.php         # enum: pending, approved, rejected (moderation)
│   │   └── Governorate.php    # the 24 governorates + limits of Tunisia
│   ├── Controllers/
│   │   ├── Controller.php     # abstract parent: render(), redirect(), flash(), CSRF, currentUser()
│   │   ├── Traits/            # SQL (PDO prepared statements) + validation + rules of each table
│   │   │   ├── FacilityQueries.php    # + the link table facility_specialty (transaction)
│   │   │   └── SpecialtyQueries.php
│   │   ├── Front/             # MapController, SpecialtyDirectoryController, ProposalController
│   │   └── Back/              # DashboardController, FacilityAdminController, SpecialtyAdminController
│   └── Views/
│       ├── layout_front.php, layout.php   # Front / Back Office shells (shared Saha+ partials)
│       ├── partials/          # facility fields shared by Front and Back Office, status badge, moderation buttons
│       └── pages/front/, pages/back/
├── assets/js/                 # forms.js (validation), map.js, location-picker.js, facility.js
├── assets/css/                # map.css, admin.css
└── docs/                      # UML diagrams (SVG + PDF), business rules, task list
```

**How a request travels:** `index.php` → `routes.php` (+ access check) → controller method → SQL in a trait (PDO) → model objects → `render()` → page view inside a layout.

**OOP:** every controller **extends** the abstract `Controller` (inheritance) and **uses** the traits it needs (reuse); models have **private** attributes with getters/setters (encapsulation); a `Facility` **holds** its `Specialty` objects (composition); `Status` is a PHP **enum**.

## Validation (contrôle de saisie)

Every form has `data-validate`: **`assets/js/forms.js`** checks the HTML rules (`required`, `minlength`, `pattern`, `type`, `data-min`/`data-max`, `data-requires-type`) and the specialty checkboxes (`specialtyProblem()`), and shows the message under the field **before** sending.
The same rules are checked again **in PHP** (`validateFacility()`, `validateSpecialty()`), so disabling JavaScript changes nothing.
The facility fields are written once (`app/Views/partials/facility_fields.php`) and used by the Back Office **and** the Front Office.

| Field | Rule |
|---|---|
| Facility name | 2 to 120 characters, unique in its city |
| Type | hospital, clinic or donation center |
| Address / city | 5 to 200 / 2 to 80 characters |
| Governorate | one of the 24 |
| Latitude, longitude | numbers inside the limits of Tunisia, not within 50 m of a facility of the same type |
| Emergency service | hospitals and clinics only, and then an Emergency specialty is required |
| Specialties offered | at least one for a hospital or a clinic, none for a donation center, all existing |
| Phone (optional) | 8 digits, optionally preceded by `+216` |
| Specialty name | 3 to 60 letters, unique |
| Specialty category | medical, surgical, diagnostic or emergency |
| Specialty description (optional) | 255 characters at most |
| Rejection reason | 5 to 255 characters |

## How to test (5 minutes)

1. **Map** (visitor): 36 markers. Choose the specialty **Cardiology**: 6 facilities remain; click one, the details list its specialties.
2. **Specialties**: tab *Specialties* → *Emergency medicine* → the facilities that offer it; filter by governorate.
3. **Near me**: on the map, click **📍 Near me** (or click on the map), choose **100 km**: nearest first, with the distance.
4. **Specialty CRUD** (log in as the administrator): *Specialties* → *Add specialty* `Psychiatry` (medical). Add `cardiology` again: refused (unique). Delete *Cardiology*: refused, 6 facilities offer it. Delete *Psychiatry*: deleted.
5. **Facility CRUD**: *Facilities* → *Add facility*, a clinic with no specialty ticked: refused. Tick *Emergency service* without *Emergency medicine*: refused. A donation center with a specialty: refused. Fill it correctly: it appears with its specialties.
6. **Proposal** (log in as the patient): *My proposals* → *Propose a facility* → *Waiting for review*, not on the map. As the administrator: *Dashboard* → *Review* → **Approve** or **Reject** with a reason.
7. **Coverage**: the dashboard lists the under-served governorates first.

## Limits and next steps

- The country is approximated by a rectangle; following the real border would need a boundary file.
- The author of a proposal is not notified by e-mail yet.
- Replace the demonstration data with verified data from an official source before any real use.

## Credits

- Map library: [Leaflet](https://leafletjs.com/)
- Tiles: © OpenStreetMap contributors (same map as Blood Donation)
- Theme: shared Saha+ UI kit (`app/shared`), Bootstrap 5

> Saha+ is an educational project. It does not replace medical professionals.
