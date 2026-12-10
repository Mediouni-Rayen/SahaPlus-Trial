# Body Atlas — Business Rules (Règles Métiers) & SQL JOINs

Two entities linked by a foreign key: **Organ (1) — (0..\*) Symptom** (`symptom.organ_id → organ.id`).
Every input and business rule is enforced **in PHP** (cannot be bypassed), mirrored **in JavaScript** (instant feedback in forms), and backed **in MySQL** (constraints & foreign keys).

## 1. Simple Business Rules (Règles Métiers Simples)

| # | Rule | PHP (Server) | JavaScript (Client) | Database (MySQL) |
|---|---|---|---|---|
| **R1** | **Unique Organ Name & URL Slug**: No two organs can share the same name (case-insensitive) or slug. | `OrganAdminController::nameExists()`, `slugExists()` | Auto-slugify + slug format check (`admin.js`) | `UNIQUE uq_organ_name`, `UNIQUE uq_organ_slug` |
| **R2** | **Structured Vitals Format**: Every organ must have at least one vital line formatted as `Label: Healthy range` with both label and value non-empty. | `OrganAdminController::validate()` | `admin.js` (Organ form) | `vitals TEXT NOT NULL` |
| **R3** | **Minimum Content Quality**: Prevention tips and red flags must each have at least one line of ≥ 4 characters; description & function 10–600 characters. | `OrganAdminController::validate()` | `admin.js` (Organ form) | `NOT NULL` |
| **R4** | **SVG Silhouette Hotspot Bounds**: Hotspot `(X, Y)` must be integers inside `X ∈ [20, 280]` and `Y ∈ [20, 580]`. | `OrganAdminController::validate()` | Interactive SVG picker + integer/range check (`admin.js`) | `CHECK chk_organ_hotspot` |
| **R5** | **Hotspot Collision Prevention**: Two organs in the **same body system** cannot have hotspots closer than 18 px (Euclidean distance) so pins never overlap on the silhouette. | `OrganAdminController::nearbyHotspotInSystem()` | Visual SVG picker | `hotspot_x`, `hotspot_y` |
| **R6** | **Referential Integrity on Delete**: An organ that still has linked symptoms **cannot be deleted**; the admin is told how many symptoms to remove/reassign first. | `OrganAdminController::delete()` (`countSymptoms`) | Confirmation prompt (`data-confirm`) | `FOREIGN KEY … ON DELETE RESTRICT` |
| **R7** | **Valid Parent Organ for Symptoms**: Every symptom must belong to an existing organ (`organ_id`). | `SymptomAdminController::validate()` (`findOrgan`) | Required select (`admin.js`) | `organ_id NOT NULL` + `FOREIGN KEY` |
| **R8** | **No Duplicate Symptom per Organ**: The same organ cannot have two symptoms with the same name (case-insensitive), while different organs *can* share a symptom name (e.g., *Shortness of breath* in Heart and Lungs). | `SymptomAdminController::duplicateSymptomForOrgan()` | — (DB-backed) | `UNIQUE uq_symptom_organ_name (organ_id, name)` |
| **R9** | **High-Severity Clinical Detail**: Symptoms with `severity = 'high'` must have a description of at least **15 characters** (vs. 8 characters for Low/Medium) to guarantee clear urgent guidance. | `SymptomAdminController::validate()` | `admin.js` (Symptom form) | `severity ENUM('low','medium','high')` |
| **R10** | **Validated Front Office Search**: Cross-organ symptom search requires either a valid severity filter or a keyword between 2 and 80 characters. | `BodyAtlasController::index()` | `atlas.js` (`data-validate-form="atlas-search"`) | — |

## 2. Advanced Business Rules

- **A1 — Cross-Organ Symptom Finder (Front Office `INNER JOIN`)**: Visitors search by keyword and/or severity across all organs (`symptom INNER JOIN organ`), ordered by clinical priority (`high → medium → low`), linking straight to the matching organ and medical specialty.
- **A2 — 3-Tier Multi-Symptom Clinical Triage (Front Office)**: Selecting symptoms on an organ page computes an automatic clinical recommendation:
  - **Urgent triage**: ≥ 1 High symptom **or** ≥ 3 Medium symptoms → rapid specialist evaluation / call SAMU 190.
  - **Medical consultation**: ≥ 1 Medium symptom **or** ≥ 3 Low symptoms → schedule an appointment with the organ's specialty.
  - **Self-care & monitoring**: 1–2 Low symptoms → rest and follow daily prevention habits.
- **A3 — Coverage & Completeness Analytics (Back Office `LEFT JOIN`)**: The Back Office Organs dashboard runs `organ LEFT JOIN symptom GROUP BY organ.id` to display KPIs (Total Organs, Linked Symptoms, High-Severity Symptoms, Incomplete Organs) and flags any organ with 0 symptoms as **Needs symptoms**.
- **A4 — 3D Multi-Organ Severity Heatmap, Persistent Clinical Triage & Printable Pre-Consultation Report**:
  - Selecting symptoms across organs illuminates affected organs directly on the **Three.js 3D body** by highest severity (`Low` green, `Medium` amber, `High` pulsing crimson).
  - On each organ page, visitors can **save** their triage assessment via a CSRF-protected `POST index.php?page=triage-save` endpoint into `symptom_check` (evaluated server-side in PHP) and generate a **Printable / PDF Pre-Consultation Summary**.
  - The Back Office computes live **Clinical Triage Analytics** (`organ LEFT JOIN symptom_check GROUP BY o.id`) and provides **formula-safe CSV exports** (`csv_safe()` neutralising `= + - @`) for Organs and Symptoms.
- **A5 — Interactive Vital Signs Self-Check Calculator (per Organ)**:
  - Turns each organ's clinical vitals (BPM, Blood Pressure, SpO2, Breathing Rate, Sleep, ALT, Bilirubin, Creatinine, Eye Pressure, Weekly Activity, Vitamin D) into an interactive range evaluator returning **Optimal**, **Borderline**, or **Attention needed** with tailored guidance.

## 3. Where the Entities Are Joined (SQL JOINs)

| Query | SQL Join | Used By |
|---|---|---|
| Symptoms with their parent organ & specialty | `symptom s INNER JOIN organ o ON s.organ_id = o.id` | Back Office Symptoms list (`SymptomAdminController::searchSymptoms`), Symptom edit (`findSymptom`), 3D Heatmap (`allSymptomsWithOrgan`) |
| Symptoms of one organ ordered by clinical severity | `symptom s INNER JOIN organ o ON s.organ_id = o.id WHERE s.organ_id = :organ_id` | Front Office Organ detail page (`Controller::symptomsByOrgan`) |
| Cross-organ symptom search by keyword & severity | `symptom s INNER JOIN organ o ON s.organ_id = o.id` | Front Office Body Atlas search (`BodyAtlasController::searchSymptomsWithOrgan`) |
| Organ coverage & high-severity symptom stats | `organ o LEFT JOIN symptom s ON s.organ_id = o.id GROUP BY o.id` | Back Office Organs KPI cards & table badges (`Controller::organCoverageStats`) |
| Clinical triage analytics per organ | `organ o LEFT JOIN symptom_check c ON c.organ_id = o.id GROUP BY o.id, o.name` | Back Office Triage Analytics KPIs & Organ CSV export (`Controller::triageAnalytics`) |

