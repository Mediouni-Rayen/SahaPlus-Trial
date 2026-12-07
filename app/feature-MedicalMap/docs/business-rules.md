# Medical Map – business rules (règles métiers)

The two entities of the module: **Facility** and **Specialty**, linked **many-to-many**:
a facility offers many specialties, a specialty is offered by many facilities.
The link is stored in the table **`facility_specialty`** (`facility_id`, `specialty_id`).

```
facility (1) ── (0..*) facility_specialty (0..*) ── (1) specialty
```

Every rule is checked **in PHP** (it cannot be bypassed), most of them also **in JavaScript** (comfort for the user),
and the most important ones a third time **in the database** (constraint).
Numbers used by the rules are written once in [`config/rules.php`](../config/rules.php).

## 1. Simple business rules (règles métiers simples)

### Facility
| # | Rule | PHP | JavaScript | Database |
|---|---|---|---|---|
| F1 | **Tunisia only**: coordinates inside the country, governorate one of the 24 | `FacilityQueries::validateFacility()`, `Governorate` | `data-min` / `data-max`, map locked on Tunisia | `CHECK chk_facility_in_tunisia`, `CHECK chk_facility_governorate` |
| F2 | Phone numbers are **Tunisian**: 8 digits, optional `+216` | `is_tunisian_phone()` | `pattern` | – |
| F3 | Two facilities cannot have the **same name in the same city** | `facilityNameTaken()` | – (needs the database) | `UNIQUE uq_facility_name_city` |
| F4 | Only a **hospital or a clinic** can have an emergency service | `validateFacility()` | `data-requires-type` | `CHECK chk_facility_emergency` |

### Specialty
| # | Rule | PHP | JavaScript | Database |
|---|---|---|---|---|
| S1 | The name is **unique** (case ignored), 3 to 60 letters | `validateSpecialty()`, `specialtyNameTaken()` | `pattern`, `minlength` | `UNIQUE uq_specialty_name` |
| S2 | The category is one of **medical, surgical, diagnostic, emergency** | `validateSpecialty()` | `required` select | `ENUM` |
| S3 | A specialty **still offered by a facility cannot be deleted** | `SpecialtyAdminController::delete()` (count from the LEFT JOIN) | confirmation | `FOREIGN KEY … ON DELETE RESTRICT` |

### Between the two entities (Facility – Specialty)
| # | Rule | PHP | JavaScript | Database |
|---|---|---|---|---|
| R1 | A **hospital or a clinic offers at least one** specialty | `validateFacility()` | `specialtyProblem()` in `forms.js` | – |
| R2 | A **donation center offers no** medical specialty (it collects blood) | `validateFacility()` | `specialtyProblem()` | – |
| R3 | A facility **with an emergency service offers a specialty of the Emergency category** | `validateFacility()` | `specialtyProblem()` (checkbox `data-category`) | – |
| R4 | The category of the **last Emergency specialty** of emergency facilities cannot be changed | `emergencyFacilitiesLosingCoverage()` (3 tables joined) | – | – |
| R5 | The same specialty is **linked only once** to a facility | `array_unique()` | checkboxes | `PRIMARY KEY (facility_id, specialty_id)` |
| R6 | Deleting a facility **deletes its links** | – | confirmation | `FOREIGN KEY … ON DELETE CASCADE` |
| R7 | The **last public emergency service of a governorate cannot be deleted** | `FacilityAdminController::delete()`, `otherEmergencyFacilitiesIn()` | confirmation | – |
| R8 | A facility and its links are saved **together or not at all** | `insertFacility()` / `updateFacility()` (**PDO transaction**) | – | InnoDB |

## 2. Advanced business rules (règles métiers avancées)

### A1. Moderation of contributions (workflow with a state machine)
Logged-in users (patients, therapists) can **propose** missing facilities, with their specialties, from the Front Office.

```
          user proposes                admin approves
 (none) ───────────────► PENDING ───────────────────► APPROVED  (public: map, specialty pages, facility page)
                           │  ▲
            admin rejects  │  │  author corrects and saves
              (+ reason)   ▼  │
                         REJECTED
```

- A facility added by an **administrator** is approved immediately; one proposed by a **user** starts as **pending**.
- **Only approved facilities are public**.
- A user sees, edits and deletes **only his own** proposals, and **only while they are not approved**.
- Correcting a **rejected** proposal sends it back to **pending**; the author sees the reason of the rejection (5 to 255 characters).
- **Anti-spam**: at most **5 proposals waiting for review** per user (`max_pending_proposals`).
- Code: `Status` (PHP enum), `ProposalController`, `FacilityAdminController::approve()/reject()`.

### A2. "Near me" – nearest care first
The visitor uses his location (or clicks on the map). MySQL computes the **distance of every facility with the Haversine formula**
(great-circle distance on the Earth, radius 6371 km), keeps those within the chosen radius and **sorts them nearest first**.
Combined with a **specialty** (e.g. *Emergency medicine*), it answers *"where is the nearest facility that can treat me?"*.
- The position must be **inside Tunisia**, the radius between 1 and 200 km, at most 10 results.
- Code: `FacilityQueries::distanceSql()`, `MapController::data()`, `assets/js/map.js`.

### A3. Duplicate detection by distance
A new facility of the **same type closer than 50 m** to an existing one is refused, and the message names the existing facility
and the distance (e.g. *"Demo Clinic – Tunis (Clinic) is already registered 24 m from this point"*).
- Code: `FacilityQueries::nearbyFacilityOfSameType()` (same Haversine formula).

### A4. Coverage analysis – under-served governorates
The Back Office dashboard analyses the **24 governorates** with one query joining the three tables
(`facility LEFT JOIN facility_specialty LEFT JOIN specialty … GROUP BY governorate`): facilities, emergency services,
specialties offered and **missing**. A governorate is flagged **under-served** when it has **no facility**,
**no emergency service** or **fewer than 4 different specialties**; the most urgent ones are listed first.
- Code: `DashboardController::coverage()`.

## 3. Where the two entities are joined (jointures)

| Query | Join | Used by |
|---|---|---|
| Specialties of facilities | `facility_specialty fs JOIN specialty s ON s.id = fs.specialty_id` | map, facility page, Back Office list, "My proposals" (`attachSpecialties()`) |
| Facilities offering a specialty | `EXISTS (SELECT … FROM facility_specialty …)` | map filter, specialty page, Back Office filter |
| Specialty with its number of facilities | `specialty s LEFT JOIN facility_specialty fs … GROUP BY s.id` | Specialties list (Back + Front), delete rule S3, dashboard bars |
| Facility with its number of specialties | `facility f LEFT JOIN facility_specialty fs … GROUP BY f.id` | `searchFacilities()` |
| Coverage per governorate | `facility LEFT JOIN facility_specialty LEFT JOIN specialty … GROUP BY governorate` | dashboard (A4) |
| Emergency facilities relying on a specialty | `facility JOIN facility_specialty` + `NOT EXISTS (… JOIN specialty …)` | rule R4 |
