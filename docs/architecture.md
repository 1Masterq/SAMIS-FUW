# Local development and architecture

## Request and workflow structure

- `routes/web.php` defines browser routes inside authentication and active
  account middleware.
- Controllers validate requests and coordinate module-specific transitions.
- Eloquent models represent workflow tables and their relationships.
- Policies and named permissions enforce server-side access; navigation
  visibility is only a usability layer.
- `AuditLogger` records important transitions with an allowlist of metadata.
- `WorkflowNotifier` sends database-channel notifications to account holders.
- Blade views render responsive Bootstrap pages; Vite compiles CSS and
  JavaScript.

The application keeps confidential notes in dedicated models with encrypted
casts. They are never added to dashboard counts or aggregate report exports.
Reports aggregate category/status counts and return CSV downloads only.

## Local development

From the project directory, set local database and application values in
`.env`, then run:

```powershell
composer install
npm install
php artisan key:generate
php artisan migrate --seed
php artisan samis:make-admin --name="SAMIS Administrator" --email="admin@example.test"
```

Run the app and asset watcher in separate terminals:

```powershell
php artisan serve
npm run dev
```

Use the local URL printed by Artisan. For a production frontend build, use
`npm run build`.

## Key directories

- `app/Http/Controllers`, `app/Policies`, `app/Models`: application behavior.
- `app/Services`: audit and workflow notification helpers.
- `database/migrations`, `database/seeders`: schema and non-user demo
  catalogues/role permissions.
- `resources/views`: Blade templates.
- `routes/web.php`: browser endpoints.
- `tests/Feature`: workflow and authorization regression tests.
- `storage/app/private`: non-public uploaded documents.

The seeders create role/permission definitions and workflow categories, not
demo accounts or student records. Create an administrator explicitly and
configure the university's role assignment process before inviting users.

## Data and policy dependencies

University-approved processes must define the final eligibility criteria,
approval thresholds, disciplinary outcomes, appeals, event risk rules,
assistance limits, retention periods, emergency escalation, and counselling
records access. The current implementation provides workflow states and
authorization points; it must not be interpreted as a university policy.
