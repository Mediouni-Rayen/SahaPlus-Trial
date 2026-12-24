# Body Atlas — Graded Validation Q&A Sheet

**Two Linked Entities (`1 — 0..*`)**: `organ` (parent) and `symptom` (child, linked via `symptom.organ_id → organ.id`).

---

## 1. All Practice Questions & Answers

### Q1 — What is a SQL `JOIN`, and why did you use `INNER JOIN` vs `LEFT JOIN`?
- **Answer**: Because `symptom` only stores `organ_id` (foreign key) and not the organ's name or specialty, a SQL `JOIN` combines `symptom` and `organ` on `s.organ_id = o.id` in one query.
  - **`INNER JOIN`** (Back Office Symptoms list & Front Office search): returns only rows that match in **both** tables.
  - **`LEFT JOIN`** (`organCoverageStats()` in Back Office Organs KPIs): returns **all** organs from the left table even if an organ has **0 symptoms** (`total_symptoms = 0`), which lets us detect incomplete organs (`Needs symptoms`).

### Q2 — What happens if I try to delete the "Heart" organ in Back Office?
- **Answer**: Blocked at **2 levels** because Heart still has 4 linked symptoms:
  1. **PHP** (`OrganAdminController::delete()`): `countSymptoms()` checks linked symptoms and flashes a red error telling the admin to remove or reassign those 4 symptoms first.
  2. **MySQL** (`body_atlas.sql`): `FOREIGN KEY (organ_id) REFERENCES organ(id) ON DELETE RESTRICT` blocks deleting any parent organ that still has child rows.

### Q3 — Why validate forms in BOTH JavaScript and PHP? What if JS is disabled?
- **Answer**: JavaScript (`admin.js`, `atlas.js`) gives instant user feedback without reloading the page. PHP validation (`validate()` in controllers) is mandatory for security because a user can disable JS in DevTools or send a raw POST request — PHP rejects invalid data with HTTP 422 before touching MySQL.

### Q4 — What is PDO, and how does your code stop SQL Injection?
- **Answer**: PDO (*PHP Data Objects*) is PHP's OOP database API (`Database.php` Singleton). We use **Prepared Statements** (`prepare()` + `execute()`) with `PDO::ATTR_EMULATE_PREPARES => false`. MySQL compiles the SQL structure with placeholders (`:slug`) first, and receives user input separately as plain text data so it can never execute as SQL code.

### Q5 — Explain how MVC works when opening `index.php?page=admin-organs`
- **Answer**:
  1. **Router** (`index.php` + `routes.php`): maps `admin-organs` to `OrganAdminController::index()`.
  2. **Controller** (`OrganAdminController.php`): reads `$_GET` filters, runs PDO queries (`searchOrgans` + `organCoverageStats`), and calls `$this->render('back/organs', [...])`.
  3. **Model** (`Organ.php`): `Organ::fromArray($row)` maps DB rows into `Organ` objects.
  4. **View** (`organs.php`): displays HTML using getters (`$organ->getName()`), with zero SQL in the view.

### Q6 — Why are attributes `private` in `Organ.php` and `Symptom.php`?
- **Answer**: **Encapsulation** (core OOP principle). `private` attributes protect object data from uncontrolled outside changes; code accesses them through public **getters and setters** (`getName()`, `setName()`).

### Q7 — Can two different organs share the same symptom name? Can one organ have the same symptom twice?
- **Answer**: Two **different** organs *can* share a symptom name (e.g., *Shortness of breath* on both Heart and Lungs), but the **same** organ *cannot* have it twice — enforced by `duplicateSymptomForOrgan()` in PHP and `UNIQUE (organ_id, name)` in MySQL.

### Q8 — What do `e(...)` and the hidden `csrf` input protect against?
- **Answer**:
  - **`e($value)`** (`htmlspecialchars`): stops **XSS** by escaping `<`, `>`, `"` so injected `<script>` tags render as harmless text.
  - **`<input type="hidden" name="csrf">`**: stops **CSRF** by verifying with `hash_equals()` that every POST request (including `POST ?page=triage-save`) came from our own session/form.
  - **`csv_safe($value)`**: prevents **CSV / Formula Injection** in Back Office exports by prefixing any cell starting with `=`, `+`, `-`, or `@` with a single quote.

### Q9 — How does the Native 3D Body Atlas connect to the MySQL database?
- **Answer**: `BodyAtlasController::index()` queries `organ` via PDO and embeds a JSON payload (`#atlas3dData`) containing each organ's `slug`, `name`, `system`, `specialty`, `hotspotX`, `hotspotY`, and `symptomCount`. `atlas3d.js` builds sculpted Three.js meshes tagged with `userData.slug` (and automatically places any newly added Back Office organ using its coordinates). `THREE.Raycaster` detects hover/clicks on 3D organs to sync tooltips, highlight organ cards, update the **3D Clinical Severity Heatmap**, and navigate to `index.php?page=organ&slug=...`.

### Q10 — How does the Printable Pre-Consultation Report & Triage Persistence work?
- **Answer**: When a visitor selects symptoms on `organ.php` and clicks **Save triage assessment**, JS sends `{ csrf, organId, symptomIds }` to `BodyAtlasController::saveTriage()`. PHP verifies the CSRF token, validates that the symptoms belong to that organ, recomputes the 3-tier triage level server-side (`self_care` / `consult` / `urgent`), and inserts a record into `symptom_check`. The Back Office then aggregates these checks via `organ LEFT JOIN symptom_check GROUP BY o.id`.

---

## 2. The 4 Core Business Rules (Règles Métiers Simples) + Advanced Rules

1. **Delete Protection**: Cannot delete an organ that still has linked symptoms (`countSymptoms()` + `ON DELETE RESTRICT`).
2. **Hotspot Bounds & Collision Check**: Coordinates `(X, Y)` must stay inside `X: 20–280, Y: 20–580` AND cannot be within **18 px** of another organ in the same body system (`nearbyHotspotInSystem()`).
3. **Structured Key Vitals (`Label: Healthy range`)**: Every line in Key Vitals must have `:` with both a non-empty label and non-empty value, because `Organ::vitalsList()` splits on `:` to build the Front Office stat cards.
4. **High-Severity Clinical Detail**: Symptoms with `severity = 'high'` must have a description of **15–400 characters** (vs. 8–400 for `low`/`medium`) so urgent warnings are always clear.
- **Advanced Rules**:
  - **Cross-Organ Symptom Finder (`INNER JOIN`)** sorted by severity (`high → medium → low`).
  - **3-Tier Clinical Triage** (`atlas.js`): ≥1 High or ≥3 Medium → Urgent/SAMU 190; ≥1 Medium or ≥3 Low → Specialist consultation; 1–2 Low → Self-care.
  - **Back Office Coverage KPIs (`LEFT JOIN`)**: counts organs, symptoms, high-severity symptoms, and incomplete organs.

