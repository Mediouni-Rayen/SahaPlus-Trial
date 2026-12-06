# Medical Map – task list (GitHub Project board)

One line = one card of the GitHub Project board (columns **Todo / In progress / Done**), label `medical-map`.

## Suivi 1 – done

| # | Card | Status |
|---|---|---|
| 1 | Use-case and class diagrams | Done |
| 2 | Integrate the shared Front Office and Back Office templates | Done |
| 3 | Facility model | Done |
| 4 | Tunisia-only interactive map (Leaflet), filters by type, governorate, city | Done |
| 5 | Back Office CRUD of facilities | Done |

## Suivi 2 – CRUD of two joined entities, Front/Back Office, validation, business rules

| # | Card | Status |
|---|---|---|
| 6 | Replace Doctor (a person = a Saha+ user) by the entity **Specialty** | Done |
| 7 | Database: `specialty` + link table `facility_specialty` (many-to-many), `UNIQUE`, `CHECK`, `FOREIGN KEY` | Done |
| 8 | Specialty model + `SpecialtyQueries` trait (SQL, validation, rules) | Done |
| 9 | Back Office: Specialty CRUD (list, search, category filter, add, edit, delete) | Done |
| 10 | Back Office: specialties offered in the facility form (checkboxes, saved in a PDO transaction) | Done |
| 11 | Back Office: dashboard (key figures, facilities per specialty, coverage) | Done |
| 12 | Back Office: moderation – approve / reject with a reason | Done |
| 13 | Front Office: map search by specialty (join on the link table) | Done |
| 14 | Front Office: Specialties pages (catalogue + facilities offering a specialty) | Done |
| 15 | Front Office: facility page with its specialties | Done |
| 16 | Front Office: "My proposals" – CRUD of the user's own facilities with their specialties | Done |
| 17 | Validation in JavaScript (`assets/js/forms.js`) and PHP for every form | Done |
| 18 | Simple business rules F1–F4, S1–S3, R1–R8 (see `business-rules.md`) | Done |
| 19 | Advanced rule A1: moderation workflow | Done |
| 20 | Advanced rule A2: "Near me" (Haversine distance) | Done |
| 21 | Advanced rule A3: duplicate detection within 50 m | Done |
| 22 | Advanced rule A4: coverage analysis of the 24 governorates | Done |
| 23 | Update the use-case and class diagrams (SVG + PDF) | Done |
| 24 | Notify the author by e-mail when a proposal is approved or rejected | Todo (idea) |
| 25 | Replace the rectangle by the real border of Tunisia | Todo (idea) |

## Git workflow used

1. Work on the branch `feature/medical-map`, never directly on `main`.
2. `git status` and `git diff` before each commit, to see exactly what goes in.
3. `git add app/feature-MedicalMap` – only this module's folder.
4. One commit per meaningful step: `git commit -m "Medical Map: <what changed>"`.
5. `git push origin feature/medical-map`, then a pull request to `main` for review.
