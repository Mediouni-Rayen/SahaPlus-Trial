# Medical Map – task list (GitHub Project board)

One line = one card of the GitHub Project board (columns **Todo / In progress / Done**), label `medical-map`.

## Suivi 1 – done

| # | Card | Status |
|---|---|---|
| 1 | Use-case and class diagrams | Done |
| 2 | Integrate the shared Front Office and Back Office templates | Done |
| 3 | Facility and Doctor models | Done |
| 4 | Tunisia-only interactive map (Leaflet), search by specialty, type, governorate, city | Done |
| 5 | Back Office CRUD of facilities and doctors | Done |

## Suivi 2 – CRUD, Front/Back Office, validation, business rules

| # | Card | Status |
|---|---|---|
| 6 | Database: moderation status, `UNIQUE` and `CHECK` rules | Done |
| 7 | SQL of each entity in a reusable trait (`FacilityQueries`, `DoctorQueries`) with JOIN queries | Done |
| 8 | Back Office: doctor list joined with its facility, filters (specialty, facility, governorate, status) | Done |
| 9 | Back Office: dashboard (key figures, doctors per specialty) | Done |
| 10 | Back Office: moderation – approve / reject with a reason | Done |
| 11 | Front Office: facility page with its doctors | Done |
| 12 | Front Office: doctor directory (search by name, specialty, governorate) | Done |
| 13 | Front Office: "My proposals" – CRUD of the user's own facilities and doctors | Done |
| 14 | Validation in JavaScript (`assets/js/forms.js`) and PHP for every form | Done |
| 15 | Simple business rules S1–S9 (see `business-rules.md`) | Done |
| 16 | Advanced rule A1: moderation workflow | Done |
| 17 | Advanced rule A2: "Near me" (Haversine distance) + emergency filter | Done |
| 18 | Advanced rule A3: duplicate detection within 50 m | Done |
| 19 | Advanced rule A4: coverage analysis of the 24 governorates | Done |
| 20 | Update the class diagram (status attributes, enum `Status`) | Todo |
| 21 | Notify the author by e-mail when a proposal is approved or rejected | Todo (idea) |
| 22 | Replace the rectangle by the real border of Tunisia | Todo (idea) |

## Git workflow used

1. Work on the branch `feature/medical-map`, never directly on `main`.
2. `git status` and `git diff` before each commit, to see exactly what goes in.
3. `git add app/feature-MedicalMap` – only this module's folder.
4. One commit per meaningful step: `git commit -m "Medical Map: <what changed>"`.
5. `git push origin feature/medical-map`, then a pull request to `main` for review.
