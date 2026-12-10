# Saha+ — Interactive 3D Body Atlas Module (`feature-BodyAtlas`)

Owner: **Ibrahim Kbaier** · Branch: `bodyatlas`

Interactive **3D & 2D anatomical Body Atlas** built with **Three.js + PHP MVC + OOP + PDO (MySQL)**. Visitors explore a translucent 3D human body with animated internal organs, run a **3D Multi-Organ Severity Heatmap**, evaluate their own readings with the **Interactive Vital Signs Self-Check Calculator**, trigger a **3-tier clinical triage** (with MySQL persistence and a **Printable / PDF Pre-Consultation Summary**), and manage Organs, Symptoms, Triage Analytics, and CSV Exports from the Back Office.

## 1. Linked Entities (`organ` — `symptom` — `symptom_check`)

- **`organ`** (parent entity): anatomical organs displayed on the 3D & 2D Body Atlas (`slug`, `name`, `system`, `description`, `function`, `vitals`, `prevention_tips`, `red_flags`, `specialty`, `hotspot_x`, `hotspot_y`).
- **`symptom`** (child entity): clinical symptoms linked via `organ_id` FK (`ON UPDATE CASCADE ON DELETE RESTRICT`).
- **`symptom_check`** (analytics entity): persistent clinical triage assessments linked via `organ_id` FK (`ON DELETE CASCADE`) storing `symptom_ids`, `symptom_count`, `triage_level` (`self_care` | `consult` | `urgent`), optional `user_id`, and timestamp.

## 2. Technical Architecture (MVC + OOP + PDO + Three.js)

| Layer | Files |
|---|---|
| **Entry point & Router** | `index.php`, `app/routes.php`, `app/helpers.php` (`e()`, `slugify()`, `csv_safe()`) |
| **Models (POO — private attributes, getters/setters, `fromArray`)** | `app/Models/Database.php` (PDO singleton), `app/Models/Organ.php`, `app/Models/Symptom.php` |
| **Controllers** | `app/Controllers/Controller.php` (shared PDO/JOIN queries, triage analytics, CSRF, flash), `Back/OrganAdminController.php` (+ CSV export), `Back/SymptomAdminController.php` (+ CSV export), `Front/BodyAtlasController.php` (+ `saveTriage` JSON endpoint & vital metrics) |
| **Native 3D Engine (Three.js)** | `assets/js/atlas3d.js` (sculpted translucent 3D body shell, beating heart, breathing lungs, 360° orbit/zoom, camera presets, X-ray opacity slider, 3D raycasting tooltips, 3D severity heatmap, single-organ 3D showcase on `organ.php`) |
| **Front Office Views & JS** | `includes/front-layout.php`, `pages/front/body_atlas.php`, `organ.php`, `assets/js/atlas.js` (3D/2D toggle, 3D heatmap, 3-tier triage + save + printable summary, vital signs calculator) |
| **Back Office Views & JS** | `app/Views/layout.php`, `pages/back/organs.php` (Coverage + Triage Analytics KPIs + CSV), `organ_form.php`, `symptoms.php` (+ CSV), `symptom_form.php`, `assets/js/admin.js` |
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

