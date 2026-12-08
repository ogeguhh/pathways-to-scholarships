# Pathways to Scholarships — Final ERD

Iteration 10 — Database Structure

Generated from sql/schema_v1.sql.

```mermaid
erDiagram
    ROLES {
        int role_id
        varchar role_name
    }
    USERS {
        int user_id
        int role_id
        varchar full_name
        varchar email
        varchar password_hash
        enum account_status
        boolean must_change_password
        timestamp created_at
    }
    STATES {
        int state_id
        varchar state_code
        varchar state_name
    }
    GRADE_LEVELS {
        int grade_id
        int grade_number
    }
    CATEGORIES {
        int category_id
        varchar category_name
    }
    FIELDS_OF_STUDY {
        int field_id
        varchar field_name
    }
    PROVIDER_TYPES {
        int provider_type_id
        varchar type_name
    }
    PROVIDERS {
        int provider_id
        int provider_type_id
        varchar provider_name
    }
    NATIONAL_THEMES {
        int theme_id
        varchar theme_name
    }
    STUDENT_PROFILES {
        int profile_id
        int user_id
        varchar student_name
        int state_id
        int grade_id
        timestamp created_at
    }
    PROFILE_INTERESTS {
        int profile_id
        int field_id
    }
    IMPORT_BATCHES {
        int import_batch_id
        int uploaded_by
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
    SCHOLARSHIPS {
        int scholarship_id
        int provider_id
        int state_id
        int theme_id
        int import_batch_id
        int created_by
        int updated_by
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
        boolean rolling_deadline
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
    }
    SCHOLARSHIP_GRADES {
        int scholarship_id
        int grade_id
    }
    SCHOLARSHIP_CATEGORIES {
        int scholarship_id
        int category_id
    }
    SCHOLARSHIP_FIELDS {
        int scholarship_id
        int field_id
    }
    SAVED_SCHOLARSHIPS {
        int profile_id
        int scholarship_id
        enum application_status
        timestamp saved_at
    }
    IMPORT_STAGING_ROWS {
        int staging_row_id
        int import_batch_id
        int duplicate_scholarship_id
        int row_number
        json raw_data
        json cleaned_data
        enum validation_status
        text validation_message
    }
    CONTACT_MESSAGES {
        int message_id
        int user_id
        varchar sender_name
        varchar sender_email
        varchar subject
        text message
        timestamp created_at
    }
    SEARCH_LOG {
        int search_id
        varchar state_filter
        varchar grade_filter
        varchar field_filter
        timestamp searched_at
    }
    AUDIT_LOG {
        int audit_id
        int user_id
        varchar action
        varchar entity_type
        int entity_id
        json details
        timestamp created_at
    }
    ROLES |o--o{ USERS : "role_id"
    PROVIDER_TYPES |o--o{ PROVIDERS : "provider_type_id"
    USERS |o--o{ STUDENT_PROFILES : "user_id"
    STATES |o--o{ STUDENT_PROFILES : "state_id"
    GRADE_LEVELS |o--o{ STUDENT_PROFILES : "grade_id"
    STUDENT_PROFILES |o--o{ PROFILE_INTERESTS : "profile_id"
    FIELDS_OF_STUDY |o--o{ PROFILE_INTERESTS : "field_id"
    USERS |o--o{ IMPORT_BATCHES : "uploaded_by"
    PROVIDERS |o--o{ SCHOLARSHIPS : "provider_id"
    STATES |o--o{ SCHOLARSHIPS : "state_id"
    NATIONAL_THEMES |o--o{ SCHOLARSHIPS : "theme_id"
    IMPORT_BATCHES |o--o{ SCHOLARSHIPS : "import_batch_id"
    USERS |o--o{ SCHOLARSHIPS : "created_by"
    USERS |o--o{ SCHOLARSHIPS : "updated_by"
    SCHOLARSHIPS |o--o{ SCHOLARSHIP_GRADES : "scholarship_id"
    GRADE_LEVELS |o--o{ SCHOLARSHIP_GRADES : "grade_id"
    SCHOLARSHIPS |o--o{ SCHOLARSHIP_CATEGORIES : "scholarship_id"
    CATEGORIES |o--o{ SCHOLARSHIP_CATEGORIES : "category_id"
    SCHOLARSHIPS |o--o{ SCHOLARSHIP_FIELDS : "scholarship_id"
    FIELDS_OF_STUDY |o--o{ SCHOLARSHIP_FIELDS : "field_id"
    STUDENT_PROFILES |o--o{ SAVED_SCHOLARSHIPS : "profile_id"
    SCHOLARSHIPS |o--o{ SAVED_SCHOLARSHIPS : "scholarship_id"
    IMPORT_BATCHES |o--o{ IMPORT_STAGING_ROWS : "import_batch_id"
    SCHOLARSHIPS |o--o{ IMPORT_STAGING_ROWS : "duplicate_scholarship_id"
    USERS |o--o{ CONTACT_MESSAGES : "user_id"
    USERS |o--o{ AUDIT_LOG : "user_id"
```

## Design Notes

- The schema contains 21 relational tables.
- Junction tables support many-to-many associations.
- Student profiles maintain separate saved scholarships.
- Import staging supports validation before commitment.
- Search and audit logs support reporting and accountability.
- Relationship cardinalities are simplified in this diagram.
- The SQL schema is the authoritative database definition.
