# Saha+ Health Tracker by Nader Oueslati

The Health Tracker module lets users record personal health measurements, review their history, manage health goals and organize medication schedules.

## Features

- Personal health dashboard
- Health measurement records
- Health goals
- Medication list and treatment schedules
- Dose activity history
- Front Office and Back Office pages
## Integration and security

This module is part of the Saha+ application and uses the shared authentication
system in `app/shared/auth/guard.php` and the accounts managed by
`app/feature-User`. Do not run it as an isolated module when validating the
integrated project.

- All Health Tracker routes require an authenticated, active Saha+ account.
- Back-office routes (`admin-*`) require the `admin` role.
- Health records and treatment data are scoped to the authenticated user's ID.
- The module uses the shared Saha+ session and its idle timeout.
- POST actions use the module's session-backed CSRF token.
- Database operations use PDO prepared statements.

## Setup

1. Configure the Saha+ User module database connection in
   `app/feature-User/config/app.local.php` (using the team's local setup).
2. Create/import the Health Tracker tables using
   `database/health_tracker.sql` into the database configured for this module.
3. Configure `config/database.local.php` if the Health Tracker tables are stored
   in a database separate from the User module database.
4. Open the module through the integrated Saha+ project and sign in with an
   active account. Do not access its pages before signing in.
