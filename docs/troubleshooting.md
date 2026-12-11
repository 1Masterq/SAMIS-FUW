# Troubleshooting

## PHP, Composer, or Node command not found

Open a new VS Code terminal after installing tools. On XAMPP, add the PHP
directory (often `C:\xampp\php`) to the Windows PATH. Verify with `php -v`,
`composer --version`, `node --version`, and `npm --version`.

## Database connection or migration errors

- Ensure XAMPP MySQL/MariaDB is running and confirm `DB_HOST`, `DB_PORT`,
  `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
- Confirm the database exists and the account has schema permissions for local
  migrations.
- Run `php artisan config:clear` after changing `.env`.
- Check `php artisan migrate:status` before retrying migrations. Do not use
  `migrate:fresh` on a database with data to preserve.
- Tests use in-memory SQLite; passing tests do not prove the configured
  MariaDB service is reachable.

## Missing page assets / Vite manifest

Run `npm install` after dependency changes and `npm run build`, or keep
`npm run dev` running in a separate local terminal.

## Login / account unavailable

Public registration creates a pending account. An authorized account manager
must activate it and assign the correct role. For local bootstrap, use the
`samis:make-admin` Artisan command. There are no seeded demo credentials.

## Upload rejected or unavailable

Use an allowed PDF, image, or office document up to 10 MiB and confirm the
current account may upload against that specific record. Ensure private storage
is writable; documents are not served from the public storage directory.

## Notifications or password reset email not delivered

The current application stores workflow notifications in the database.
Outbound email/SMS delivery requires provider configuration and is not
currently implemented. Configure the Laravel mail transport before relying on
password reset delivery.
