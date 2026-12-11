# Testing report and known limitations

## Verification run

The latest complete automated run used `php artisan test --compact`:

- 34 tests passed.
- 199 assertions passed.
- Tests ran with in-memory SQLite and exercised Laravel migrations without
  modifying the configured XAMPP database.

A live XAMPP MariaDB 10.11 database named `samis` was also initialized using
the migration and seed commands. All application migrations were applied and
the role/permission and workflow category seeders completed. A local
administrator was created interactively and no default credentials are in
source control.

The production frontend build (`npm run build`) completed successfully.
`vendor/bin/pint --dirty --format agent` completed successfully, the application
registered 101 routes, and `composer audit` reported no known security
advisories at the time of the check.

These are local automated checks, not a penetration test, load test, real
browser/accessibility certification, or proof of production readiness.

## Covered behaviors

Feature tests cover account lifecycle and permissions, organization and event
approval flows, disciplinary review and appeals, scholarship decisions,
welfare confidentiality and assistance, counselling privacy and scheduling,
anonymous feedback, private document access, notification ownership, aggregate
report permissions, and core schema relationships.

## Not yet implemented or verified

- PDF, Excel, Word, detailed staff workload, academic-session/semester and
  faculty/department report exports or analytics.
- Email and SMS notification delivery; current workflow notifications use the
  database channel only.
- Automatic counselling-slot generation, recurring availability, and
  appointment reminders.
- User-facing audit log browser, report schedules, or custom report builder.
- Production MySQL/MariaDB migration, backup/restore, performance/load testing,
  deployment configuration, and real-browser/mobile verification. The local
  XAMPP database was not available for a non-test migration.
- Institution-specific policy and privacy decisions, including records
  retention, outcomes, escalation, eligibility, and approval thresholds.
