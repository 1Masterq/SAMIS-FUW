# Database relationships

The schema is managed by timestamped Laravel migrations in
`database/migrations`. MySQL/MariaDB is the intended operational database;
automated tests use an isolated in-memory SQLite database.

```mermaid
erDiagram
    USERS ||--o| STUDENT_PROFILES : has
    USERS ||--o| STAFF_PROFILES : has
    USERS }o--o{ ROLES : assigned
    ROLES }o--o{ PERMISSIONS : grants
    USERS ||--o{ AUDIT_EVENTS : acts
    USERS ||--o{ NOTIFICATIONS : receives

    ORGANISATION_CATEGORIES ||--o{ ORGANISATIONS : classifies
    USERS ||--o{ ORGANISATIONS : creates
    ORGANISATIONS ||--o{ ORGANISATION_REVIEWS : reviewed
    ORGANISATIONS ||--o{ ORGANISATION_RENEWALS : renews
    ORGANISATIONS ||--o{ ORGANISATION_EXECUTIVES : appoints
    USERS ||--o{ ORGANISATION_EXECUTIVES : serves
    ORGANISATIONS ||--o{ ORGANISATION_MEMBERSHIPS : has
    USERS ||--o{ ORGANISATION_MEMBERSHIPS : requests

    ORGANISATIONS o|--o{ EVENTS : sponsors
    EVENT_CATEGORIES ||--o{ EVENTS : classifies
    VENUES o|--o{ EVENTS : hosts
    EVENTS ||--o{ EVENT_REVIEWS : reviewed
    EVENTS ||--o| EVENT_COMPLETION_REPORTS : closes

    DISCIPLINARY_CATEGORIES ||--o{ DISCIPLINARY_CASES : classifies
    USERS o|--o{ DISCIPLINARY_CASES : reports
    DISCIPLINARY_CASES ||--o{ DISCIPLINARY_INVESTIGATION_RECORDS : investigates
    DISCIPLINARY_CASES ||--o{ DISCIPLINARY_HEARINGS : schedules
    DISCIPLINARY_CASES ||--o{ DISCIPLINARY_DECISIONS : recommends
    DISCIPLINARY_CASES ||--o{ DISCIPLINARY_APPEALS : receives

    SCHOLARSHIP_CATEGORIES ||--o{ SCHOLARSHIP_OPPORTUNITIES : classifies
    SCHOLARSHIP_OPPORTUNITIES ||--o{ SCHOLARSHIP_APPLICATIONS : receives
    USERS ||--o{ SCHOLARSHIP_APPLICATIONS : applies
    SCHOLARSHIP_APPLICATIONS ||--o{ SCHOLARSHIP_APPLICATION_REVIEWS : reviewed
    SCHOLARSHIP_APPLICATIONS ||--o| SCHOLARSHIP_AWARDS : may_award

    WELFARE_CATEGORIES ||--o{ WELFARE_REQUESTS : classifies
    USERS ||--o{ WELFARE_REQUESTS : requests
    WELFARE_REQUESTS ||--o{ WELFARE_ASSESSMENTS : assessed
    WELFARE_REQUESTS ||--o{ WELFARE_ASSISTANCES : supported
    WELFARE_REQUESTS ||--o{ WELFARE_CASE_NOTES : documents

    COUNSELLING_CATEGORIES ||--o{ COUNSELLING_APPOINTMENTS : classifies
    USERS ||--o{ COUNSELLING_AVAILABILITY_SLOTS : publishes
    COUNSELLING_AVAILABILITY_SLOTS ||--o| COUNSELLING_APPOINTMENTS : books
    COUNSELLING_APPOINTMENTS ||--o{ COUNSELLING_APPOINTMENT_EVENTS : tracks
    COUNSELLING_APPOINTMENTS ||--o{ COUNSELLING_APPOINTMENT_RESCHEDULES : reschedules
    COUNSELLING_APPOINTMENTS ||--o| COUNSELLING_NOTES : privately_records

    FEEDBACK_CATEGORIES ||--o{ FEEDBACK_SUBMISSIONS : classifies
    USERS o|--o{ FEEDBACK_SUBMISSIONS : may_submit
    FEEDBACK_SUBMISSIONS ||--o{ FEEDBACK_REVIEWS : reviewed
    DOCUMENTS }o--|| USERS : uploaded_by
    DOCUMENTS }o--|| WORKFLOW_RECORDS : attaches_to
```

## Design notes

- Role assignments and permission grants are many-to-many (`role_user`,
  `permission_role`). Sensitive professional permissions are not granted to
  system administrators by default.
- Organisation and event approval histories, disciplinary records, scholarship
  reviews, welfare assessments, counselling histories, and feedback reviews
  use module-specific tables instead of one untyped workflow table.
- `documents` uses an explicitly allowlisted polymorphic reference to a supported
  workflow record. Files are stored on the private local disk; the public
  storage directory is not used for these records.
- `audit_events` stores actor, event name, polymorphic subject, safe metadata,
  and timestamp. It intentionally excludes confidential note and evidence
  contents. Audit subject morph aliases are enforced in the application.
- Counselling notes and welfare case notes are separate from routine staff
  records and use Laravel encrypted casts. Back up `APP_KEY` securely: encrypted
  values cannot be decrypted without the matching key.
- Anonymous feedback and anonymous disciplinary reports store no reporter user
  ID. No unnecessary reporter identity field is created.
- The schema does not yet include normalized faculty, department, academic
  session, or semester reference tables. Some current criteria and event profile
  values are entered as text.
- No migration has been applied to the user's XAMPP database. Review the
  configured connection and take a backup before applying migrations to any
  database containing valuable data.
