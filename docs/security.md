# Security and deployment notes

## Implemented safeguards

- Password hashing and framework CSRF/session protections.
- Active-account middleware, login/registration/password-reset throttles, and
  server-side role/permission policies.
- Query-builder/Eloquent parameter binding and server-side validation.
- Enforced polymorphic aliases and allowlisted documentable record types.
- Private file storage, MIME/extension/size validation, authorization on
  upload/download, and download audit events.
- Separate encrypted counselling and welfare note records, with narrower
  access than ordinary case visibility.
- Anonymous feedback and reports do not store the account ID.
- Audit-event metadata is allowlisted; report exports contain only category,
  status, and counts.

## Before production

1. Use HTTPS and secure cookie/session settings. Disable debug mode and ensure
   logs and error pages do not reveal private data.
2. Store secrets outside source control. Protect and back up `APP_KEY`; rotate
   it only with a reviewed re-encryption plan.
3. Keep MySQL/MariaDB private, use least-privilege accounts, enable encrypted
   backups, and test database restore.
4. Put private uploads on access-controlled storage with malware scanning,
   encrypted backups, retention rules, and monitored capacity.
5. Configure a real email provider only after verifying reset and notification
   workflows. SMS integration is not implemented. Current workflow notices
   are in-system database notifications only.
6. Define monitoring, incident response, data subject access/deletion,
   retention, account provisioning, and emergency escalation with the
   university.
7. Perform an independent security and privacy review before storing real
   student records. Automated feature tests are not a penetration test or
   deployment certification.

## Sensitive-data boundaries

System-administrator role membership does not automatically grant counselling
or welfare-note access. Counselling notes are restricted to the assigned
counsellor policy; counselling reports are aggregate statistics. Welfare
records and evidence are permission controlled. Anonymous feedback limits
follow-up by design. Never place secrets or sensitive record contents in audit
metadata, logs, screenshots, source control, or test fixtures.

The product is not an emergency-response service. University policy must
identify and publicize the correct crisis contact and escalation path.
