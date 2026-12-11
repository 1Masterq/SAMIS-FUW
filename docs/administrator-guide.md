# Administrator guide

## Initial local administrator

After migrations and seeders, run:

```powershell
php artisan samis:make-admin --name="SAMIS Administrator" --email="admin@example.test"
```

The command prompts for a strong password and does not print it. It can reset
an existing account only after explicit confirmation. No shared or default
credentials are created.

## Account and role administration

Use **Accounts** to create and activate accounts and assign standard roles.
Sensitive professional role assignment is intentionally restricted to the
designated Dean permission. System administrators can configure venues and
accounts but do not receive access to counselling notes or sensitive module
records by default.

Assign only roles approved for the person's university duties. Test an account
with each role and confirm it cannot access unrelated records. Avoid sharing
accounts.

## Database and operations

- Seeders create role and permission definitions and workflow category
  catalogues. They do not create staff, students, or sample cases.
- Back up MySQL/MariaDB and securely preserve `APP_KEY` before production
  changes; encrypted counselling and welfare notes depend on that key.
- Keep uploaded documents on private storage and verify filesystem permissions
  and backup encryption.
- Use a separate, least-privilege database account for runtime and a controlled
  migration process for schema changes.
- Keep application debug output disabled in production, update dependencies,
  review logs, and test restore procedures.
- The app records audit events, but currently does not provide a user-facing
  audit-log browser. Use approved operational database access until that module
  is built.

## University configuration still required

Approve role assignments, retention and deletion periods, eligibility,
approval limits, disciplinary categories/outcomes, appeal procedures,
emergency contact procedures, report access, and external notification
providers before production use.
