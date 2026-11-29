# Saha+ – Medical Map

Module of the **Saha+** platform (PW – 2A8, Esprit School of Engineering, 2026–2027).
Owner: **Rayen Mediouni**.

The Medical Map lets a visitor find hospitals, clinics, donation centers and their doctors on an interactive map, and lets the users of Saha+ propose the ones that are missing. **Its scope is Tunisia only**, across the 24 governorates.

> **Demonstration data.** Every facility and doctor delivered with this module is fictional (`is_demo = 1`). They are not real establishments or practitioners. Phone numbers are empty and e-mails use the reserved test domain `example.com`.

## Features

**Front Office**
- **Map** of Tunisia (Leaflet): one marker per *approved* facility, search by doctor specialty, type, governorate and city.
- **Near me**: nearest facilities first with their distance (Haversine formula in MySQL), optional *emergency service only*.
- **Facility page**: information, small map, and its doctors (doctor JOIN facility).
- **Find a doctor**: directory of the approved doctors by name, specialty or governorate, each with its facility.
- **My proposals** (logged-in users): propose a missing facility or doctor, follow its status, edit or delete it while it is not approved, correct a rejected one.

**Back Office (administrators)**
- **Dashboard**: key figures, proposals waiting for review, doctors per specialty, coverage analysis of the 24 governorates.
- **Facilities** and **Doctors**: full CRUD, search and filters (type, specialty, facility, governorate, status), location picker on a map.
- **Moderation**: approve a proposal, or reject it with a reason shown to its author.

**Everywhere**: validation of every form in JavaScript **and** PHP, CSRF token on every form that changes data, access by role (shared Saha+ accounts).

## Business rules

The full list (simple rules S1–S9, advanced rules A1–A4, and every JOIN) is in **[docs/business-rules.md](docs/business-rules.md)**.

| Advanced rule | In one sentence |
|---|---|
| A1 Moderation | Users propose, administrators approve or reject with a reason; only approved data is public; at most 5 pending proposals per user. |
| A2 Near me | Nearest facilities first (Haversine distance), within a radius, optionally emergency services only. |
| A3 Duplicates | A facility of the same type closer than 50 m to an existing one is refused. |
| A4 Coverage | Governorates with no facility, no emergency service or fewer than 2 doctors are flagged on the dashboard. |

## UML

| Use case diagram | Class diagram |
|---|---|
| ![Use case diagram](docs/use-case-diagram.svg) | ![Class diagram](docs/class-diagram.svg) |

Relationship: **Facility (1) — (0..\*) Doctor**. A doctor belongs to exactly one facility; a facility has zero or many doctors.

## Installation

Requirements: XAMPP (PHP 8.1 or newer, MySQL/MariaDB) and an internet connection (Bootstrap, Leaflet, fonts and map tiles are loaded online).

1. Put the repository in `C:\xampp\htdocs\` (or run the PHP built-in server, see below).
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open phpMyAdmin (`http://localhost/phpmyadmin`), tab **Import**, and import, in this order:
   1. `app/feature-User/database/user.sql` – the shared Saha+ accounts (table `user` and the demo accounts);
   2. `app/feature-MedicalMap/database/medical_map.sql` – the tables `facility` and `doctor`, demonstration data and 3 demo proposals.

   Importing `medical_map.sql` again resets these two tables only.
4. If your MySQL user is not `root` with an empty password, see **"Access denied" error** below.
5. Open the module:

| Page | `.../app/feature-MedicalMap/index.php?page=` | Who |
|---|---|---|
| Map | `map` (default) | everybody |
| Facility page | `facility&id=1` | everybody |
| Find a doctor | `doctors` | everybody |
| My proposals | `my-proposals` | logged-in users |
| Dashboard | `dashboard` | administrators |
| Facilities / Doctors | `admin-facilities` / `admin-doctors` | administrators |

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
│   └── rules.php              # numbers of the business rules (5 pending proposals, 50 m, radius…)
├── database/medical_map.sql   # tables, UNIQUE / CHECK / FOREIGN KEY constraints, demonstration data
├── app/
│   ├── routes.php             # page key => [Controller, method, public | user | admin]
│   ├── helpers.php            # is_tunisian_phone(), text_length(), rule(), format_distance()
│   ├── Models/                # the data only: private attributes, getters/setters, fromArray() – no SQL
│   │   ├── Database.php       # shared PDO connection (singleton)
│   │   ├── Status.php         # enum: pending, approved, rejected (moderation)
│   │   ├── Governorate.php    # the 24 governorates + limits of Tunisia
│   │   ├── Facility.php       # a facility (+ number of doctors and distance, from the SQL queries)
│   │   └── Doctor.php         # a doctor (+ name, city, governorate of its facility, from the JOIN)
│   ├── Controllers/
│   │   ├── Controller.php     # abstract parent: render(), redirect(), flash(), CSRF, currentUser()
│   │   ├── Traits/            # SQL (PDO prepared statements) + validation + rules of each table
│   │   │   ├── FacilityQueries.php
│   │   │   └── DoctorQueries.php
│   │   ├── Front/             # MapController, DoctorDirectoryController, ProposalController
│   │   └── Back/              # DashboardController, FacilityAdminController, DoctorAdminController
│   └── Views/
│       ├── layout_front.php, layout.php   # Front / Back Office shells (shared Saha+ partials)
│       ├── partials/          # form fields shared by Front and Back Office, status badge, moderation buttons
│       └── pages/front/, pages/back/
├── assets/js/                 # forms.js (validation), map.js, location-picker.js, facility.js
├── assets/css/                # map.css, admin.css
└── docs/                      # UML diagrams, business rules, task list
```

**How a request travels:** `index.php` → `routes.php` (+ access check) → controller method → SQL in a trait (PDO) → model objects → `render()` → page view inside a layout.

**OOP:** every controller **extends** the abstract `Controller` (inheritance) and **uses** the traits it needs (reuse); models have **private** attributes with getters/setters (encapsulation); `Status` is a PHP **enum**.

**Theme:** the module does not copy the UI kit. Its layouts include the partials and CSS of `app/shared/`, so it always follows the common Saha+ theme.

## Validation (contrôle de saisie)

Every form has `data-validate`: **`assets/js/forms.js`** checks the HTML rules (`required`, `minlength`, `pattern`, `type="email"`,
`data-min`/`data-max`, `data-requires-type`) and shows the message under the field **before** sending.
The same rules are checked again **in PHP** (`validateFacility()`, `validateDoctor()`), so disabling JavaScript changes nothing.
The facility and doctor fields are written once (`app/Views/partials/facility_fields.php`, `doctor_fields.php`) and used by
the Back Office **and** the Front Office, so both sides always apply the same rules.

| Field | Rule |
|---|---|
| Facility name | 2 to 120 characters, unique in its city |
| Type | hospital, clinic or donation center |
| Address / city | 5 to 200 / 2 to 80 characters |
| Governorate | one of the 24 |
| Latitude, longitude | numbers inside the limits of Tunisia, not within 50 m of a facility of the same type |
| Emergency service | hospitals and clinics only |
| Phone (optional) | 8 digits, optionally preceded by `+216` |
| Doctor first / last name | 2 to 60 characters, starting with a letter |
| Specialty | one of `Doctor::SPECIALTIES` |
| E-mail (optional) | valid address, unique |
| Doctor's facility | must exist and be approved |
| Rejection reason | 5 to 255 characters |

## Tunisia-only rule

| Level | Where | What |
|---|---|---|
| Database | `medical_map.sql` | `CHECK` on latitude/longitude and on the governorate name |
| Controller | `Governorate.php`, `FacilityQueries::validateFacility()`, `searchFacilities()` | list of the 24 governorates, limits of the country, search restricted to these limits |
| Controller | `MapController::data()` | an unknown governorate or a "near me" position outside Tunisia returns no result |
| Map | `map.js`, `location-picker.js` | the map cannot be dragged or zoomed away from Tunisia; the outside is darkened |

**Known limit:** the country is approximated by a rectangle (latitude 30.20–37.60, longitude 7.50–11.65).

## Map background (tiles)

| Key | Provider | Note |
|---|---|---|
| `satellite` (default) | Esri World Imagery | Attribution is displayed. For anything beyond this school prototype, create a free ArcGIS developer account, or switch to `streets`. |
| `streets` | OpenStreetMap | Free for light use, attribution displayed. Used automatically if the satellite tiles fail to load. |

To change the default, edit `'default'` in `config/map.php`.

## How to test (5 minutes)

1. **Map** (visitor): 36 markers. Type `Dermatology`: 5 facilities remain.
2. **Near me**: click **📍 Near me** (or click on the map), choose **100 km**, tick **Emergency service only**: nearest first, with the distance.
3. **Directory**: *Find a doctor* → specialty *Cardiology*: each doctor shows his facility (JOIN). Click a facility: its page and its doctors.
4. **Proposal** (log in as the patient): *My proposals* → *Propose a facility*. Save it empty: JavaScript messages.
   Place a clinic **less than 50 m** from *Demo Clinic – Tunis*: refused (duplicate). Fill it correctly: *Waiting for review*, not on the map.
5. **Moderation** (log in as the administrator): the *Dashboard* lists it → *Review* → **Reject** with a reason, or **Approve**: it appears on the map.
6. **Rules**: tick *Emergency service* on a donation center → refused. Delete a facility that has doctors → refused. Reuse another doctor's e-mail → refused.
7. **Coverage**: the dashboard lists the under-served governorates first.

## Limits and next steps

- The country is approximated by a rectangle; following the real border would need a boundary file.
- The author of a proposal is not notified by e-mail yet.
- The class diagram does not show the moderation attributes yet.
- Replace the demonstration data with verified data from an official source before any real use.

## Credits

- Map library: [Leaflet](https://leafletjs.com/)
- Tiles: Esri World Imagery, © OpenStreetMap contributors
- Theme: shared Saha+ UI kit (`app/shared`), Bootstrap 5

> Saha+ is an educational project. It does not replace medical professionals.
