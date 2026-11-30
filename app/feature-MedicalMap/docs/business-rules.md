# Medical Map – business rules (règles métiers)

Two entities linked by a foreign key: **Facility (1) — (0..\*) Doctor** (`doctor.facility_id → facility.id`).
Every rule is checked **in PHP** (it cannot be bypassed), most of them also **in JavaScript** (comfort for the user),
and the most important ones a third time **in the database** (constraint).

Numbers used by the rules are written once in [`config/rules.php`](../config/rules.php).

## 1. Simple business rules (règles métiers simples)

| # | Rule | PHP | JavaScript | Database |
|---|---|---|---|---|
| S1 | **Tunisia only**: coordinates inside the country, governorate one of the 24 | `FacilityQueries::validateFacility()`, `Governorate` | `data-min` / `data-max` on latitude and longitude, map locked on Tunisia | `CHECK chk_facility_in_tunisia`, `CHECK chk_facility_governorate` |
| S2 | Phone numbers are **Tunisian**: 8 digits, optional `+216` | `is_tunisian_phone()` | `pattern` | – |
| S3 | Two facilities cannot have the **same name in the same city** | `facilityNameTaken()` | – (needs the database) | `UNIQUE uq_facility_name_city` |
| S4 | Only a **hospital or a clinic** can have an emergency service (not a donation center) | `validateFacility()` | `data-requires-type` on the checkbox | `CHECK chk_facility_emergency` |
| S5 | A doctor works in exactly **one existing and approved** facility | `validateDoctor()` | `required` on the select (only approved facilities are listed) | `facility_id NOT NULL` + `FOREIGN KEY` |
| S6 | A doctor's **e-mail is unique** | `doctorEmailTaken()` | `type="email"` | `UNIQUE uq_doctor_email` |
| S7 | The **same doctor** cannot be registered twice in the same facility | `doctorAlreadyInFacility()` | – | `UNIQUE uq_doctor_name_facility` |
| S8 | A facility that **still has doctors cannot be deleted** | `FacilityAdminController::delete()` (count from the LEFT JOIN) | confirmation before deleting | `FOREIGN KEY … ON DELETE RESTRICT` |
| S9 | A rejection must be **explained** (5 to 255 characters) | `reject()` | `required minlength maxlength` | `rejection_reason VARCHAR(255)` |

## 2. Advanced business rules (règles métiers avancées)

### A1. Moderation of contributions (workflow with a state machine)
Logged-in users (patients, therapists) can **propose** missing facilities and doctors from the Front Office.

```
          user proposes                admin approves
 (none) ───────────────► PENDING ───────────────────► APPROVED  (public: map, directory, facility page)
                           │  ▲
            admin rejects  │  │  author corrects and saves
              (+ reason)   ▼  │
                         REJECTED
```

- A row added by an **administrator** is approved immediately; a row proposed by a **user** starts as **pending**.
- **Only approved rows are public** (map, directory, facility page, statistics).
- A user sees, edits and deletes **only his own** proposals, and **only while they are not approved**.
- Correcting a **rejected** proposal sends it back to **pending**; the author sees the reason of the rejection.
- **Anti-spam**: at most **5 proposals waiting for review** per user (`max_pending_proposals`).
- A doctor can be approved only if **his facility is approved**.
- Code: `Status` (PHP enum), `ProposalController`, `FacilityAdminController::approve()/reject()`, `DoctorAdminController::approve()/reject()`.

### A2. "Near me" – nearest care first
The visitor uses his location (or clicks on the map). MySQL computes the **distance of every facility with the Haversine formula**
(great-circle distance on the Earth, radius 6371 km), keeps those within the chosen radius and **sorts them nearest first**.
Combined with **"Emergency service only"**, it answers the question *"where is the nearest emergency?"*.
- The position must be **inside Tunisia**, the radius between 1 and 200 km, at most 10 results.
- Code: `FacilityQueries::distanceSql()`, `MapController::data()`, `assets/js/map.js`.

### A3. Duplicate detection by distance
A new facility of the **same type closer than 50 m** to an existing one is refused, and the message names the existing facility
and the distance (e.g. *"Demo Clinic – Tunis (Clinic) is already registered 24 m from this point"*).
This keeps the map clean even when users write the name differently.
- Code: `FacilityQueries::nearbyFacilityOfSameType()` (same Haversine formula).

### A4. Coverage analysis – under-served governorates
The Back Office dashboard analyses the **24 governorates** with one query (`facility LEFT JOIN doctor … GROUP BY governorate`):
facilities, emergency services, doctors, specialties present and **missing**.
A governorate is flagged **under-served** when it has **no facility**, **no emergency service** or **fewer than 2 doctors**,
and the most urgent ones are listed first. It shows the administrators where to add care first.
- Code: `DashboardController::coverage()`.

## 3. Where the two entities are joined (jointures)

| Query | Join | Used by |
|---|---|---|
| Doctor with its facility | `doctor d JOIN facility f ON f.id = d.facility_id` | Back Office doctor list, directory, map, "My proposals" |
| Facility with its number of doctors | `facility f LEFT JOIN doctor d … GROUP BY f.id` | Back Office facility list, delete rule S8 |
| Facilities having a doctor of a specialty | `EXISTS (SELECT … FROM doctor …)` | map search by specialty |
| Coverage per governorate | `facility f LEFT JOIN doctor d … GROUP BY f.governorate` | dashboard (A4) |
| Doctors per specialty | `doctor d JOIN facility f … GROUP BY d.specialty` | dashboard |
