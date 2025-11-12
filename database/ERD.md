# ERD — Manajemen Aset DISHUB (derived from manajemen_aset_dishub_1.sql)

This document contains a Mermaid ER diagram derived from the SQL dump in `database/manajemen_aset_dishub_1.sql`.

Open the `.mmd` file with a Mermaid previewer (VS Code Mermaid Preview extension) or paste the contents into https://mermaid.live to view the diagram.

```mermaid
%% include from ERD.mmd
erDiagram
    %% See `database/ERD.mmd` for full machine-readable mermaid
    ACTIVITY_LOGS {
        int id PK
        int user_id
        text activity
        varchar ip_address
        timestamp created_at
    }

    ADMIN {
        int id PK
        varchar username
        varchar password
        varchar nama
        varchar email
        varchar role
        tinyint is_active
        timestamp last_login
        timestamp created_at
    }

    USERS {
        int id PK
        varchar nip UNIQUE
        varchar password
        varchar nama
        enum role
        longtext permissions
        varchar jabatan_level
        int pegawai_id FK
        timestamp created_at
        timestamp updated_at
    }

    PEGAWAI {
        int id PK
        varchar nip UNIQUE
        varchar nama
        varchar jabatan
        varchar unit_kerja
        varchar telepon
        varchar email
        timestamp created_at
        timestamp updated_at
    }

    ASET_KENDARAAN {
        int id PK
        varchar no_rangka UNIQUE
        varchar no_mesin UNIQUE
        varchar no_polisi
        varchar nama_pemakai
        varchar lokasi
    }

    PEMELIHARAAN {
        int id PK
        int kendaraan_id FK
        int created_by FK
    }

    PEMINJAMAN {
        int id PK
        int pegawai_id FK
        int kendaraan_id FK
    }

    PEMINJAMAN_APPROVALS {
        int id PK
        int peminjaman_id FK
        int user_id FK
    }

    SYSTEM_SETTINGS {
        int id PK
        varchar setting_key UNIQUE
    }

    %% relationships (summary)
    PEGAWAI ||--o{ USERS : "creates/has"
    USERS ||--o{ PEMINJAMAN : "makes"
    ASET_KENDARAAN ||--o{ PEMELIHARAAN : "maintains"
    ASET_KENDARAAN ||--o{ PEMINJAMAN : "is_used_in"
    PEMINJAMAN ||--o{ PEMINJAMAN_APPROVALS : "has"
    USERS ||--o{ PEMINJAMAN_APPROVALS : "approves"
    USERS ||--o{ ACTIVITY_LOGS : "generates"

```

Notes:
- Primary keys, unique constraints and foreign keys were inferred from the SQL dump and represented in the diagram.
- Sensitive tables: `admin`, `users`, and SQL dumps contain password hashes — keep backups secure.
- For more detail see `database/manajemen_aset_dishub_1.sql` (field list, indexes and constraints are in the dump).
