# KHADRA foundation relationships

This operational view represents the current migrations. The approved physical ERD is still needed for architecture sign-off.

```mermaid
erDiagram
    USERS ||--o{ ORGANIZATION_MEMBERS : enrolls
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : has
    ORGANIZATION_MEMBERS ||--o| EMPLOYEES : qualifies_as
    ORGANIZATIONS ||--o{ DEPARTMENTS : owns
    DEPARTMENTS ||--o{ POSITIONS : defines
    DEPARTMENTS ||--o{ TEAMS : houses
    TEAMS ||--o{ TEAM_MEMBERS : includes
    EMPLOYEES ||--o{ TEAM_MEMBERS : joins
    ORGANIZATIONS ||--o{ SHIFTS : defines
    SHIFTS o|--o{ EMPLOYEE_SCHEDULES : assigned_to
    EMPLOYEES ||--o{ EMPLOYEE_SCHEDULES : follows
    EMPLOYEES ||--o{ ATTENDANCE_RECORDS : records
    EMPLOYEE_SCHEDULES o|--o{ ATTENDANCE_RECORDS : supports
    EMPLOYEES ||--o{ WORK_LOGS : records
    TEAMS o|--o{ WORK_LOGS : groups
    ATTENDANCE_RECORDS o|--o{ WORK_LOGS : relates_to
    MEDIA_FILES ||--o{ VERIFICATION_DOCUMENTS : stores
    MEDIA_FILES ||--o{ EMPLOYEE_DOCUMENTS : stores
```

See [dictionary](DATABASE_DICTIONARY.md) and the committed or working-tree migration definitions under `backend/database/migrations` for constraint details.
