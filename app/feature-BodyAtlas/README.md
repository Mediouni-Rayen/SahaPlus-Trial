# Saha+ — Interactive Body Atlas Module (`feature-BodyAtlas`)

Interactive anatomical Body Atlas allowing visitors to explore human organs, inspect healthy vitals/prevention tips/red flags, search symptoms across all organs, and run a 3-tier clinical triage — backed by a full MVC + OOP + PDO Back Office for managing **Organs** and **Symptoms**.

## 1. Linked Entities (`1 — 0..*`)

- **`organ`** (parent entity): anatomical organs/zones displayed on the interactive SVG silhouette (`slug`, `name`, `system`, `description`, `function`, `vitals`, `prevention_tips`, `red_flags`, `specialty`, `hotspot_x`, `hotspot_y`).
- **`symptom`** (child entity): clinical symptoms linked via `organ_id` foreign key (`CONSTRAINT fk_symptom_organ FOREIGN KEY (organ_id) REFERENCES organ (id) ON UPDATE CASCADE ON DELETE RESTRICT`).

## 2. Technical Architecture (MVC + OOP + PDO)

| Layer | Files |
|---|---|
| **Entry point & Router** | `index.php`, `app/routes.php`, `app/helpers.php` |
| **Models (POO — private attributes, getters/setters, `fromArray`)** | `app/Models/Database.php` (PDO singleton), `app/Models/Organ.php`, `app/Models/Symptom.php` |
| **Controllers** | `app/Controllers/Controller.php` (shared PDO/JOIN queries, CSRF, flash messages), `Back/OrganAdminController.php`, `Back/SymptomAdminController.php`, `Front/BodyAtlasController.php` |
| **Back Office Views** | `app/Views/layout.php`, `pages/back/organs.php`, `organ_form.php`, `symptoms.php`, `symptom_form.php` |
| **Front Office Views** | `includes/front-layout.php`, `pages/front/body_atlas.php`, `organ.php`, `organ_not_found.php` |
| **Client-side JS & Validation** | `assets/js/admin.js` (Organ/Symptom validation, slug helper, SVG hotspot picker, delete confirm), `assets/js/atlas.js` (layer tabs, hotspot/card highlight, search validation, 3-tier triage) |
| **Database** | `database/body_atlas.sql`, `database/install.php`, `config/database.php` |

## 3. Setup & Running

1. Start MySQL (XAMPP / MariaDB / WAMP).
2. Import `database/body_atlas.sql` in phpMyAdmin **or** run:
   ```bash
   php app/feature-BodyAtlas/database/install.php
   ```
3. Open in your browser:
   - **Front Office**: `app/feature-BodyAtlas/index.php?page=body-atlas`
   - **Back Office (Organs)**: `app/feature-BodyAtlas/index.php?page=admin-organs`
   - **Back Office (Symptoms)**: `app/feature-BodyAtlas/index.php?page=admin-symptoms`

## 4. Business Rules & SQL JOINs

See [`docs/business-rules.md`](docs/business-rules.md) for the complete list of simple & advanced business rules, validation layers (JS + PHP + MySQL), and SQL JOIN queries.

