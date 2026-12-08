# Pathways to Scholarships — Final ERD

## Iteration 10 — Implemented Database

Generated from the actual local database schema.

- Tables: 21
- Foreign key relationships: 26

```mermaid
erDiagram
    USERS o|--o{ AUDIT_LOG : "user_id"
    USERS o|--o{ CONTACT_MESSAGES : "user_id"
    USERS o|--o{ IMPORT_BATCHES : "uploaded_by"
    SCHOLARSHIPS o|--o{ IMPORT_STAGING_ROWS : "duplicate_scholarship_id"
    IMPORT_BATCHES ||--o{ IMPORT_STAGING_ROWS : "import_batch_id"
    FIELDS_OF_STUDY ||--o{ PROFILE_INTERESTS : "field_id"
    STUDENT_PROFILES ||--o{ PROFILE_INTERESTS : "profile_id"
    PROVIDER_TYPES ||--o{ PROVIDERS : "provider_type_id"
    STUDENT_PROFILES ||--o{ SAVED_SCHOLARSHIPS : "profile_id"
    SCHOLARSHIPS ||--o{ SAVED_SCHOLARSHIPS : "scholarship_id"
    USERS o|--o{ SCHOLARSHIPS : "created_by"
    IMPORT_BATCHES o|--o{ SCHOLARSHIPS : "import_batch_id"
    PROVIDERS ||--o{ SCHOLARSHIPS : "provider_id"
    STATES o|--o{ SCHOLARSHIPS : "state_id"
    NATIONAL_THEMES o|--o{ SCHOLARSHIPS : "theme_id"
    USERS o|--o{ SCHOLARSHIPS : "updated_by"
    CATEGORIES ||--o{ SCHOLARSHIP_CATEGORIES : "category_id"
    SCHOLARSHIPS ||--o{ SCHOLARSHIP_CATEGORIES : "scholarship_id"
    FIELDS_OF_STUDY ||--o{ SCHOLARSHIP_FIELDS : "field_id"
    SCHOLARSHIPS ||--o{ SCHOLARSHIP_FIELDS : "scholarship_id"
    GRADE_LEVELS ||--o{ SCHOLARSHIP_GRADES : "grade_id"
    SCHOLARSHIPS ||--o{ SCHOLARSHIP_GRADES : "scholarship_id"
    GRADE_LEVELS ||--o{ STUDENT_PROFILES : "grade_id"
    STATES ||--o{ STUDENT_PROFILES : "state_id"
    USERS ||--o{ STUDENT_PROFILES : "user_id"
    ROLES ||--o{ USERS : "role_id"

    AUDIT_LOG {
        int audit_id PK
        int user_id FK
        varchar action
        varchar entity_type
        int entity_id
        longtext details
        timestamp created_at
    }

    CATEGORIES {
        int category_id PK
        varchar category_name UK
    }

    CONTACT_MESSAGES {
        int message_id PK
        int user_id FK
        varchar sender_name
        varchar sender_email
        varchar subject
        text message
        timestamp created_at
    }

    FIELDS_OF_STUDY {
        int field_id PK
        varchar field_name UK
    }

    GRADE_LEVELS {
        int grade_id PK
        int grade_number UK
    }

    IMPORT_BATCHES {
        int import_batch_id PK
        int uploaded_by FK
        varchar file_name
        varchar contributing_student
        timestamp imported_at
        datetime committed_at
        datetime rolled_back_at
        enum batch_status
        int total_rows
        int ready_rows
        int warning_rows
        int duplicate_rows
        int error_rows
    }

    IMPORT_STAGING_ROWS {
        int staging_row_id PK
        int import_batch_id FK
        int duplicate_scholarship_id FK
        int row_number
        longtext raw_data
        longtext cleaned_data
        enum validation_status
        text validation_message
    }

    NATIONAL_THEMES {
        int theme_id PK
        varchar theme_name UK
    }

    PROFILE_INTERESTS {
        int profile_id PK,FK
        int field_id PK,FK
    }

    PROVIDERS {
        int provider_id PK
        int provider_type_id FK
        varchar provider_name
    }

    PROVIDER_TYPES {
        int provider_type_id PK
        varchar type_name UK
    }

    ROLES {
        int role_id PK
        varchar role_name UK
    }

    SAVED_SCHOLARSHIPS {
        int profile_id PK,FK
        int scholarship_id PK,FK
        enum application_status
        timestamp saved_at
    }

    SCHOLARSHIPS {
        int scholarship_id PK
        int provider_id FK
        int state_id FK
        int theme_id FK
        int import_batch_id FK
        int created_by FK
        int updated_by FK
        varchar scholarship_name
        varchar official_url
        varchar normalized_url
        text discovery_source
        enum national_or_state_local
        enum school_level
        decimal award_amount_min
        decimal award_amount_max
        int number_of_awards
        enum renewable
        decimal maximum_potential_value
        date application_open_date
        date application_deadline
        tinyint rolling_deadline
        text residency_requirement
        decimal minimum_gpa
        enum financial_need_required
        enum essay_required
        enum recommendation_required
        enum transcript_test_required
        enum community_service_required
        enum leadership_required
        text other_eligibility
        enum application_method
        date verification_date
        text notes
        varchar contributing_student
        enum status
        timestamp created_at
        timestamp updated_at
        binary active_duplicate_hash UK
    }

    SCHOLARSHIP_CATEGORIES {
        int scholarship_id PK,FK
        int category_id PK,FK
    }

    SCHOLARSHIP_FIELDS {
        int scholarship_id PK,FK
        int field_id PK,FK
    }

    SCHOLARSHIP_GRADES {
        int scholarship_id PK,FK
        int grade_id PK,FK
    }

    SEARCH_LOG {
        int search_id PK
        varchar state_filter
        varchar grade_filter
        varchar field_filter
        timestamp searched_at
    }

    STATES {
        int state_id PK
        varchar state_code UK
        varchar state_name UK
    }

    STUDENT_PROFILES {
        int profile_id PK
        int user_id FK
        varchar student_name
        int state_id FK
        int grade_id FK
        timestamp created_at
    }

    USERS {
        int user_id PK
        int role_id FK
        varchar full_name
        varchar email UK
        varchar password_hash
        enum account_status
        tinyint must_change_password
        timestamp created_at
    }

```

## Design Notes

- Primary keys identify individual records.
- Foreign keys enforce referential integrity.
- Junction tables support many-to-many relationships.
- Student and Parent accounts manage academic profiles.
- Saved scholarships belong to individual profiles.
- Import batches preserve upload and validation history.
- Audit records track significant system actions.
- Search logs record anonymous search filter activity.
- Scholarship creation and updates reference user accounts.
- Duplicate staging records can reference existing scholarships.
- The SQL schema remains authoritative for indexes, constraints,
  default values and referential actions.
- Relationship lines represent foreign keys; additional unique
  constraints may further restrict cardinality.
