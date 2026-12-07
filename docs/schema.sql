-- SIM PKL SMKN 1 Kota Bekasi
-- Skema acuan MySQL 8.4 / InnoDB / utf8mb4_0900_ai_ci. Selaras dengan PRD v6 dan TRD v2.0.
-- Dokumen acuan: implementasikan lewat migrasi Laravel, bukan dijalankan langsung di produksi.
-- Waktu bisnis DATETIME zona Asia/Jakarta. Status berupa VARCHAR yang dipetakan ke PHP enum.
-- Semua FK RESTRICT. Tidak ada kolom NIK (BR-99).

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- ---------------------------------------------------------------------------
-- 01. AKUN DAN MASTER AKADEMIK
-- ---------------------------------------------------------------------------

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL,
    email_normalized VARCHAR(254) NOT NULL,
    password VARCHAR(255) NULL,                         -- NULL sampai pengguna mengatur password
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    remember_token VARCHAR(100) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email_normalized (email_normalized),
    KEY idx_users_active_name (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- NIP dan pangkat untuk guru, Kaprog, dan Kepala Sekolah (dipakai di surat dan formulir).
CREATE TABLE staff_profiles (
    user_id BIGINT UNSIGNED NOT NULL,
    nip VARCHAR(30) NULL,
    rank_title VARCHAR(80) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_staff_profiles_nip (nip),
    CONSTRAINT fk_staff_profiles_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Satu baris = satu tahun ajaran sekaligus periode PKL (rencana tanggal dan kunci periode).
CREATE TABLE academic_years (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(50) NOT NULL,
    starts_on DATE NOT NULL,
    ends_on DATE NOT NULL,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    current_slot TINYINT GENERATED ALWAYS AS
        (CASE WHEN is_current = 1 THEN 1 ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_academic_years_code (code),
    UNIQUE KEY uq_academic_years_current (current_slot),
    CONSTRAINT chk_academic_year_dates CHECK (starts_on < ends_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- name = satu nama resmi sesuai surat sekolah (BR-99).
CREATE TABLE majors (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_majors_code (code),
    KEY idx_majors_active_name (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE classrooms (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    major_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    grade_level TINYINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_classrooms_year_major_name (academic_year_id, major_id, name),
    UNIQUE KEY uq_classrooms_id_year (id, academic_year_id),
    UNIQUE KEY uq_classrooms_id_major (id, major_id),
    KEY idx_classrooms_major (major_id, academic_year_id),
    CONSTRAINT fk_classrooms_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_classrooms_major FOREIGN KEY (major_id)
        REFERENCES majors (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE students (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    nis VARCHAR(30) NOT NULL,
    nisn VARCHAR(20) NULL,
    phone VARCHAR(30) NULL,
    address TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_user (user_id),
    UNIQUE KEY uq_students_nis (nis),
    UNIQUE KEY uq_students_nisn (nisn),
    CONSTRAINT fk_students_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Impor ulang (upsert NIS) memperbarui baris tahun berjalan; itulah kenaikan kelas (BR-53).
CREATE TABLE student_enrollments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    classroom_id BIGINT UNSIGNED NOT NULL,
    attendance_no SMALLINT UNSIGNED NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'active',
    enrolled_at DATETIME NULL,
    ended_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_enrollment_student_year (student_id, academic_year_id),
    UNIQUE KEY uq_enrollment_id_student_year (id, student_id, academic_year_id),
    KEY idx_enrollments_class_status (classroom_id, status),
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id)
        REFERENCES students (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_enrollments_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_enrollments_class_year FOREIGN KEY (classroom_id, academic_year_id)
        REFERENCES classrooms (id, academic_year_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Kaprog dan guru per jurusan, Walas per kelas. Pengganti sementara = Hubin mengubah baris ini (BR-81).
CREATE TABLE academic_staff_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    assignment_role VARCHAR(20) NOT NULL,
    major_id BIGINT UNSIGNED NULL,
    classroom_id BIGINT UNSIGNED NULL,
    starts_at DATETIME NULL,
    ended_at DATETIME NULL,
    scope_key VARCHAR(40) GENERATED ALWAYS AS
        (CASE WHEN classroom_id IS NOT NULL
              THEN CONCAT('C:', classroom_id)
              ELSE CONCAT('M:', major_id) END) STORED,
    active_assignment_key VARCHAR(160) GENERATED ALWAYS AS
        (CASE WHEN ended_at IS NULL
              THEN CONCAT(academic_year_id, ':', assignment_role, ':', scope_key, ':', user_id)
              ELSE NULL END) STORED,
    exclusive_scope_key VARCHAR(100) GENERATED ALWAYS AS
        (CASE WHEN ended_at IS NULL AND assignment_role IN ('kaprog', 'walas')
              THEN CONCAT(assignment_role, ':', scope_key)
              ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_active_assignment (active_assignment_key),
    UNIQUE KEY uq_staff_exclusive_scope (academic_year_id, exclusive_scope_key),
    KEY idx_staff_user_year_role (user_id, academic_year_id, assignment_role),
    KEY idx_staff_major_role (major_id, academic_year_id, assignment_role),
    KEY idx_staff_class_role (classroom_id, academic_year_id, assignment_role),
    CONSTRAINT fk_staff_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_staff_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_staff_major FOREIGN KEY (major_id)
        REFERENCES majors (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_staff_class_year FOREIGN KEY (classroom_id, academic_year_id)
        REFERENCES classrooms (id, academic_year_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_staff_assignment_scope CHECK (
        (assignment_role = 'walas' AND classroom_id IS NOT NULL AND major_id IS NULL)
        OR
        (assignment_role IN ('kaprog', 'guru') AND major_id IS NOT NULL AND classroom_id IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 02. PERUSAHAAN, PIHAK EKSTERNAL, DAN KUOTA
-- ---------------------------------------------------------------------------

CREATE TABLE companies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(180) NOT NULL,
    address TEXT NULL,
    email VARCHAR(254) NULL,
    email_normalized VARCHAR(254) NULL,
    website VARCHAR(255) NULL,
    website_normalized VARCHAR(255) NULL,
    phone VARCHAR(40) NULL,
    phone_normalized VARCHAR(40) NULL,
    contact_name VARCHAR(150) NULL,                    -- kontak CP, disamarkan sebelum disetujui (BR-08)
    contact_phone VARCHAR(40) NULL,
    notes TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    merged_into_company_id BIGINT UNSIGNED NULL,
    merged_at DATETIME NULL,
    merged_by BIGINT UNSIGNED NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_companies_email_normalized (email_normalized),
    UNIQUE KEY uq_companies_website_normalized (website_normalized),
    UNIQUE KEY uq_companies_phone_normalized (phone_normalized),
    KEY idx_companies_name (name),
    KEY idx_companies_active (is_active),
    CONSTRAINT fk_companies_merged_into FOREIGN KEY (merged_into_company_id)
        REFERENCES companies (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_companies_merged_by FOREIGN KEY (merged_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Direktori penanda tangan industri dan penguji eksternal (penguji tidak butuh perusahaan).
CREATE TABLE external_people (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    organization VARCHAR(180) NULL,
    email VARCHAR(254) NOT NULL,
    email_normalized VARCHAR(254) NOT NULL,
    phone VARCHAR(40) NULL,
    email_verified_at DATETIME NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    notes TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_external_people_email (email_normalized),
    KEY idx_external_people_name (full_name),
    KEY idx_external_people_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- contact_role: pembimbing_industri | kepala_industri. Satu orang aktif per peran per perusahaan.
CREATE TABLE company_contacts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_id BIGINT UNSIGNED NOT NULL,
    external_person_id BIGINT UNSIGNED NOT NULL,
    contact_role VARCHAR(32) NOT NULL,
    starts_at DATETIME NOT NULL,
    ended_at DATETIME NULL,
    current_role_key VARCHAR(100) GENERATED ALWAYS AS
        (CASE WHEN ended_at IS NULL THEN CONCAT(company_id, ':', contact_role) ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_company_contacts_current_role (current_role_key),
    UNIQUE KEY uq_company_contacts_person_role (company_id, external_person_id, contact_role, starts_at),
    KEY idx_company_contacts_person (external_person_id, ended_at),
    CONSTRAINT fk_company_contacts_company FOREIGN KEY (company_id)
        REFERENCES companies (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_company_contacts_person FOREIGN KEY (external_person_id)
        REFERENCES external_people (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Perusahaan per periode. quota_override NULL = pakai settings.quota_default (BR-02).
-- Barisnya dikunci (FOR UPDATE) saat membentuk kelompok surat pengantar dan memplot guru (TRD 9.1).
CREATE TABLE company_periods (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    quota_override SMALLINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_company_period (company_id, academic_year_id),
    UNIQUE KEY uq_company_period_id_year (id, academic_year_id),
    KEY idx_company_period_year (academic_year_id, is_active),
    CONSTRAINT fk_company_period_company FOREIGN KEY (company_id)
        REFERENCES companies (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_company_period_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Usulan perusahaan dari siswa; Hubin memverifikasi sebelum menjadi Perusahaan (BR-101, BR-102).
CREATE TABLE company_proposals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    address VARCHAR(255) NULL,
    phone VARCHAR(40) NULL,
    email VARCHAR(150) NULL,
    contact_name VARCHAR(150) NULL,
    contact_phone VARCHAR(40) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    review_note VARCHAR(500) NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    company_id BIGINT UNSIGNED NULL,
    company_period_id BIGINT UNSIGNED NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_company_proposals_student_year (student_id, academic_year_id, status),
    KEY idx_company_proposals_status (status),
    CONSTRAINT fk_company_proposals_student FOREIGN KEY (student_id)
        REFERENCES students (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_company_proposals_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_company_proposals_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_company_proposals_company FOREIGN KEY (company_id)
        REFERENCES companies (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_company_proposals_period FOREIGN KEY (company_period_id)
        REFERENCES company_periods (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT chk_company_proposal_status CHECK (status IN ('menunggu', 'divalidasi', 'ditolak'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 03. REGISTRI BERKAS PRIVAT
-- ---------------------------------------------------------------------------

CREATE TABLE files (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid CHAR(36) NOT NULL,
    disk VARCHAR(40) NOT NULL,
    path VARCHAR(500) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(150) NOT NULL,
    extension VARCHAR(20) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    sha256 CHAR(64) NOT NULL,
    category VARCHAR(40) NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_files_uuid (uuid),
    UNIQUE KEY uq_files_disk_path (disk, path),
    KEY idx_files_category_created (category, created_at),
    KEY idx_files_sha256 (sha256),
    CONSTRAINT fk_files_uploader FOREIGN KEY (uploaded_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 04. PENGAJUAN DAN RIWAYAT
-- ---------------------------------------------------------------------------

-- major_id dan classroom_id adalah snapshot saat pengajuan, untuk filter dan cakupan peran.
CREATE TABLE applications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id BIGINT UNSIGNED NOT NULL,
    student_enrollment_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    major_id BIGINT UNSIGNED NOT NULL,
    classroom_id BIGINT UNSIGNED NOT NULL,
    company_period_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'draft',
    start_date DATE NULL,
    end_date DATE NULL,
    letter_delivered_at DATETIME NULL,                 -- siswa menandai surat sudah diserahkan (BR-94)
    company_reply_file_id BIGINT UNSIGNED NULL,
    company_reply_uploaded_at DATETIME NULL,
    submitted_at DATETIME NULL,
    accepted_at DATETIME NULL,
    accepted_by BIGINT UNSIGNED NULL,
    accept_override_reason VARCHAR(500) NULL,          -- alasan melewati kuota (BR-02)
    withdrawn_at DATETIME NULL,
    withdrawn_by BIGINT UNSIGNED NULL,
    withdrawn_reason VARCHAR(500) NULL,
    active_academic_year_id BIGINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN status NOT IN ('rejected', 'withdrawn', 'dibatalkan', 'tidak_ada_balasan')
              THEN academic_year_id ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_application_one_active_per_student_year (student_id, active_academic_year_id),
    UNIQUE KEY uq_application_id_year (id, academic_year_id),
    KEY idx_applications_year_status (academic_year_id, status),
    KEY idx_applications_major_status (major_id, status),
    KEY idx_applications_class_status (classroom_id, status),
    KEY idx_applications_company_status (company_period_id, status),
    KEY idx_applications_enrollment_status (student_enrollment_id, status),
    KEY idx_applications_student_status (student_id, status),
    CONSTRAINT fk_applications_student FOREIGN KEY (student_id)
        REFERENCES students (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_enrollment_student_year FOREIGN KEY
        (student_enrollment_id, student_id, academic_year_id)
        REFERENCES student_enrollments (id, student_id, academic_year_id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_class_year FOREIGN KEY (classroom_id, academic_year_id)
        REFERENCES classrooms (id, academic_year_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_class_major FOREIGN KEY (classroom_id, major_id)
        REFERENCES classrooms (id, major_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_company_period_year FOREIGN KEY (company_period_id, academic_year_id)
        REFERENCES company_periods (id, academic_year_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_company_reply_file FOREIGN KEY (company_reply_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_accepted_by FOREIGN KEY (accepted_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_applications_withdrawn_by FOREIGN KEY (withdrawn_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_application_dates CHECK (start_date IS NULL OR end_date IS NULL OR start_date <= end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Riwayat yang terlihat siswa dan pihak terkait (BR-85); terpisah dari audit_logs.
CREATE TABLE application_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT UNSIGNED NOT NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    actor_role VARCHAR(40) NULL,
    action VARCHAR(60) NOT NULL,
    status_from VARCHAR(40) NULL,
    status_to VARCHAR(40) NULL,
    note TEXT NULL,
    metadata JSON NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_app_histories_application_time (application_id, created_at),
    KEY idx_app_histories_actor_time (actor_user_id, created_at),
    CONSTRAINT fk_app_histories_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_app_histories_actor FOREIGN KEY (actor_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 05. SURAT, NOMOR, DAN KELOMPOK SURAT PENGANTAR
-- ---------------------------------------------------------------------------

-- number_kind: pengantar | tugas (tugas pembimbing dan visitasi berbagi urutan) | keterangan.
CREATE TABLE letter_number_sequences (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    number_kind VARCHAR(20) NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    last_number BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_letter_sequence_kind_year (number_kind, academic_year_id),
    CONSTRAINT fk_letter_sequences_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- letter_type: pengantar | tugas_pembimbing | tugas_visitasi | keterangan.
-- status: berlaku | digantikan | dicabut. Surat dibuat setelah PDF-nya jadi, sehingga pdf_file_id wajib.
CREATE TABLE letters (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    letter_type VARCHAR(24) NOT NULL,
    number_kind VARCHAR(20) NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    company_period_id BIGINT UNSIGNED NULL,
    supervisor_user_id BIGINT UNSIGNED NULL,
    sequence_no BIGINT UNSIGNED NOT NULL,
    letter_number VARCHAR(100) NOT NULL,
    verification_token_hash CHAR(64) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'berlaku',
    status_reason VARCHAR(500) NULL,
    replaced_by_letter_id BIGINT UNSIGNED NULL,
    valid_from DATETIME NULL,                          -- visitasi
    valid_until DATETIME NULL,                         -- visitasi, 23:59 WIB hari terakhir (BR-48)
    pdf_file_id BIGINT UNSIGNED NOT NULL,
    principal_signature_file_id BIGINT UNSIGNED NOT NULL,
    issued_at DATETIME NOT NULL,
    issued_by BIGINT UNSIGNED NOT NULL,
    active_supervision_key VARCHAR(60) GENERATED ALWAYS AS
        (CASE WHEN status = 'berlaku' AND letter_type = 'tugas_pembimbing'
              THEN CONCAT(company_period_id, ':', supervisor_user_id) ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_letters_number_sequence (number_kind, academic_year_id, sequence_no),
    UNIQUE KEY uq_letters_number (letter_number),
    UNIQUE KEY uq_letters_verification_token (verification_token_hash),
    UNIQUE KEY uq_letters_active_supervision (active_supervision_key),
    UNIQUE KEY uq_letters_id_year (id, academic_year_id),
    KEY idx_letters_company_period (company_period_id, letter_type, status),
    KEY idx_letters_supervisor (supervisor_user_id, academic_year_id, letter_type),
    CONSTRAINT fk_letters_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letters_company_period_year FOREIGN KEY (company_period_id, academic_year_id)
        REFERENCES company_periods (id, academic_year_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letters_supervisor FOREIGN KEY (supervisor_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letters_replaced_by FOREIGN KEY (replaced_by_letter_id)
        REFERENCES letters (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letters_pdf FOREIGN KEY (pdf_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letters_signature FOREIGN KEY (principal_signature_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letters_issuer FOREIGN KEY (issued_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_letters_type CHECK (letter_type IN
        ('pengantar', 'tugas_pembimbing', 'tugas_visitasi', 'keterangan')),
    CONSTRAINT chk_letters_status CHECK (status IN ('berlaku', 'digantikan', 'dicabut')),
    CONSTRAINT chk_letters_number_kind CHECK (
        (letter_type = 'pengantar' AND number_kind = 'pengantar')
        OR (letter_type IN ('tugas_pembimbing', 'tugas_visitasi') AND number_kind = 'tugas')
        OR (letter_type = 'keterangan' AND number_kind = 'keterangan')
    ),
    CONSTRAINT chk_letters_shape CHECK (
        (letter_type = 'pengantar' AND company_period_id IS NOT NULL AND supervisor_user_id IS NULL)
        OR (letter_type = 'tugas_pembimbing' AND company_period_id IS NOT NULL
            AND supervisor_user_id IS NOT NULL)
        OR (letter_type = 'tugas_visitasi' AND company_period_id IS NOT NULL
            AND supervisor_user_id IS NOT NULL AND valid_from IS NOT NULL AND valid_until IS NOT NULL)
        OR (letter_type = 'keterangan')
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Siswa yang tercantum di surat (pengantar maks. 6, tugas pembimbing maks. 10, keterangan 1).
CREATE TABLE letter_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    letter_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_letter_item_application (letter_id, application_id),
    KEY idx_letter_items_application (application_id, letter_id),
    CONSTRAINT fk_letter_items_letter FOREIGN KEY (letter_id)
        REFERENCES letters (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letter_items_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dokumentasi visitasi (gambar) milik surat tugas visitasi.
CREATE TABLE letter_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    letter_id BIGINT UNSIGNED NOT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_letter_documents_file (file_id),
    KEY idx_letter_documents_letter (letter_id),
    CONSTRAINT fk_letter_documents_letter FOREIGN KEY (letter_id)
        REFERENCES letters (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letter_documents_file FOREIGN KEY (file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_letter_documents_uploader FOREIGN KEY (uploaded_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Kelompok surat pengantar (BR-14). Satu kelompok terbuka per perusahaan-periode; ditutup saat
-- berisi 6 siswa atau saat suratnya terbit. Siswa susulan membuka kelompok baru.
CREATE TABLE introduction_groups (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    company_period_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    letter_id BIGINT UNSIGNED NULL,
    closed_at DATETIME NULL,
    open_company_period_id BIGINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN letter_id IS NULL AND closed_at IS NULL THEN company_period_id ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_intro_group_open (open_company_period_id),
    UNIQUE KEY uq_intro_group_letter (letter_id),
    KEY idx_intro_group_company (company_period_id, letter_id),
    CONSTRAINT fk_intro_group_company_period_year FOREIGN KEY (company_period_id, academic_year_id)
        REFERENCES company_periods (id, academic_year_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_intro_group_letter FOREIGN KEY (letter_id)
        REFERENCES letters (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE introduction_group_members (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    group_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    joined_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_intro_member_application (application_id),
    KEY idx_intro_member_group (group_id, joined_at),
    CONSTRAINT fk_intro_member_group FOREIGN KEY (group_id)
        REFERENCES introduction_groups (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_intro_member_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 06. PLOTTING GURU DAN BIMBINGAN
-- ---------------------------------------------------------------------------

-- end_reason: diganti | mundur. Penugasan berakhir tanpa terbit surat baru saat mundur (BR-06).
CREATE TABLE supervisor_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT UNSIGNED NOT NULL,
    teacher_user_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ended_at DATETIME NULL,
    end_reason VARCHAR(16) NULL,
    active_application_id BIGINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN ended_at IS NULL THEN application_id ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_supervisor_active_application (active_application_id),
    KEY idx_supervisor_teacher_active (teacher_user_id, ended_at),
    KEY idx_supervisor_application_history (application_id, starts_at),
    CONSTRAINT fk_supervisor_assignment_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_supervisor_assignment_teacher FOREIGN KEY (teacher_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_supervisor_assignment_actor FOREIGN KEY (assigned_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_supervisor_end_reason CHECK (end_reason IS NULL OR end_reason IN ('diganti', 'mundur'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Satu interaksi = satu unggahan siswa yang sudah dibalas (replied_at terisi), BR-21.
CREATE TABLE guidance_entries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT UNSIGNED NOT NULL,
    supervisor_assignment_id BIGINT UNSIGNED NULL,
    student_file_id BIGINT UNSIGNED NOT NULL,
    feedback_file_id BIGINT UNSIGNED NULL,
    student_note TEXT NULL,
    teacher_user_id BIGINT UNSIGNED NULL,
    teacher_feedback TEXT NULL,
    uploaded_at DATETIME NOT NULL,
    replied_at DATETIME NULL,
    last_reminded_at DATETIME NULL,
    archived_at DATETIME NULL,                         -- saat siswa mundur (BR-06)
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_guidance_application_time (application_id, uploaded_at),
    KEY idx_guidance_waiting_teacher (teacher_user_id, replied_at, uploaded_at),
    CONSTRAINT fk_guidance_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_guidance_assignment FOREIGN KEY (supervisor_assignment_id)
        REFERENCES supervisor_assignments (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_guidance_student_file FOREIGN KEY (student_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_guidance_feedback_file FOREIGN KEY (feedback_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_guidance_teacher FOREIGN KEY (teacher_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 07. LAPORAN AKHIR DAN RANTAI 5-TTD
-- ---------------------------------------------------------------------------

-- public_token_hash: QR lembar pengesahan. approval_sheet_file_id dibuat saat pertama diunduh.
CREATE TABLE reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'menunggu_bagian_akhir',
    current_step TINYINT UNSIGNED NULL,
    final_part_marked_at DATETIME NULL,
    public_token_hash CHAR(64) NULL,
    approval_sheet_file_id BIGINT UNSIGNED NULL,
    legit_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reports_application (application_id),
    UNIQUE KEY uq_reports_public_token (public_token_hash),
    KEY idx_reports_status_step (status, current_step),
    CONSTRAINT fk_reports_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_reports_approval_sheet FOREIGN KEY (approval_sheet_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_reports_current_step CHECK (current_step IS NULL OR current_step BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE report_versions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id BIGINT UNSIGNED NOT NULL,
    version_no SMALLINT UNSIGNED NOT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    sha256 CHAR(64) NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL,
    created_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_report_version (report_id, version_no),
    UNIQUE KEY uq_report_version_id_report (id, report_id),
    KEY idx_report_versions_uploaded (report_id, uploaded_at),
    CONSTRAINT fk_report_versions_report FOREIGN KEY (report_id)
        REFERENCES reports (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_versions_file FOREIGN KEY (file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_versions_uploader FOREIGN KEY (uploaded_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Keadaan terkini per langkah. status: waiting | approved | rejected. method: digital | fallback.
CREATE TABLE report_approvals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id BIGINT UNSIGNED NOT NULL,
    step_no TINYINT UNSIGNED NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'waiting',
    method VARCHAR(16) NULL,
    signed_version_id BIGINT UNSIGNED NULL,
    signer_user_id BIGINT UNSIGNED NULL,
    signer_external_person_id BIGINT UNSIGNED NULL,
    signed_at DATETIME NULL,
    latest_note TEXT NULL,
    last_reminded_at DATETIME NULL,
    same_signer_exception_by BIGINT UNSIGNED NULL,     -- pengecualian BR-28
    same_signer_exception_reason VARCHAR(500) NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_report_approval_step (report_id, step_no),
    KEY idx_report_approvals_status (step_no, status),
    KEY idx_report_approvals_external_signer (signer_external_person_id, status),
    CONSTRAINT fk_report_approvals_report FOREIGN KEY (report_id)
        REFERENCES reports (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approvals_version_report FOREIGN KEY (signed_version_id, report_id)
        REFERENCES report_versions (id, report_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approvals_user FOREIGN KEY (signer_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approvals_external FOREIGN KEY (signer_external_person_id)
        REFERENCES external_people (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approvals_exception FOREIGN KEY (same_signer_exception_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_report_approval_step CHECK (step_no BETWEEN 1 AND 5),
    CONSTRAINT chk_report_approval_signer CHECK (
        signer_user_id IS NULL OR signer_external_person_id IS NULL
    ),
    CONSTRAINT chk_report_approval_method CHECK (method IS NULL OR method IN ('digital', 'fallback'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Riwayat append-only: setuju, tolak, atau TTD basah (fallback).
CREATE TABLE report_approval_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id BIGINT UNSIGNED NOT NULL,
    step_no TINYINT UNSIGNED NOT NULL,
    event_type VARCHAR(16) NOT NULL,
    method VARCHAR(16) NOT NULL DEFAULT 'digital',
    signed_version_id BIGINT UNSIGNED NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    signer_external_person_id BIGINT UNSIGNED NULL,
    proof_file_id BIGINT UNSIGNED NULL,
    note TEXT NULL,
    occurred_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_report_approval_events_report_step (report_id, step_no, occurred_at),
    KEY idx_report_approval_events_actor (actor_user_id, occurred_at),
    CONSTRAINT fk_report_approval_events_report FOREIGN KEY (report_id)
        REFERENCES reports (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approval_events_version_report FOREIGN KEY (signed_version_id, report_id)
        REFERENCES report_versions (id, report_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approval_events_actor FOREIGN KEY (actor_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approval_events_external FOREIGN KEY (signer_external_person_id)
        REFERENCES external_people (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_report_approval_events_proof FOREIGN KEY (proof_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_report_event_step CHECK (step_no BETWEEN 1 AND 5),
    CONSTRAINT chk_report_event_type CHECK (event_type IN ('approved', 'rejected')),
    CONSTRAINT chk_report_event_method CHECK (method IN ('digital', 'fallback'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 08. PORTAL EKSTERNAL (TAUTAN + OTP EMAIL)
-- ---------------------------------------------------------------------------

-- purpose: defense (penguji) | report_signing (TTD 3/4) | industry_assessment.
-- Satu tautan aktif per target (BR-49). Dicabut otomatis dengan revoke_reason 'otp_gagal'.
CREATE TABLE external_access_links (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purpose VARCHAR(24) NOT NULL,
    external_person_id BIGINT UNSIGNED NOT NULL,
    company_period_id BIGINT UNSIGNED NULL,
    major_id BIGINT UNSIGNED NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    revoked_by BIGINT UNSIGNED NULL,
    revoke_reason VARCHAR(40) NULL,
    active_key VARCHAR(120) GENERATED ALWAYS AS
        (CASE WHEN revoked_at IS NOT NULL THEN NULL
              WHEN purpose = 'industry_assessment'
                  THEN CONCAT(purpose, ':', company_period_id, ':', major_id)
              ELSE CONCAT(purpose, ':', external_person_id) END) STORED,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_external_link_token (token_hash),
    UNIQUE KEY uq_external_link_active_target (active_key),
    KEY idx_external_links_person_expiry (external_person_id, expires_at, revoked_at),
    KEY idx_external_links_company_scope (company_period_id, major_id, purpose),
    CONSTRAINT fk_external_links_person FOREIGN KEY (external_person_id)
        REFERENCES external_people (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_external_links_company_period FOREIGN KEY (company_period_id)
        REFERENCES company_periods (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_external_links_major FOREIGN KEY (major_id)
        REFERENCES majors (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_external_links_revoker FOREIGN KEY (revoked_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_external_links_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_external_link_purpose CHECK (purpose IN
        ('defense', 'report_signing', 'industry_assessment')),
    CONSTRAINT chk_external_link_scope CHECK (
        (purpose IN ('defense', 'report_signing') AND company_period_id IS NULL AND major_id IS NULL)
        OR
        (purpose = 'industry_assessment' AND company_period_id IS NOT NULL AND major_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE external_access_challenges (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    link_id BIGINT UNSIGNED NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    consumed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_external_challenges_link (link_id, created_at),
    CONSTRAINT fk_external_challenges_link FOREIGN KEY (link_id)
        REFERENCES external_access_links (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_external_challenge_attempts CHECK (attempts <= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 09. FORMULIR PENILAIAN DAN SKEMA PENILAIAN
-- ---------------------------------------------------------------------------

-- assessor_type: industry | defense. Template RPL dan DKV diseed dengan is_template = 1 tanpa periode.
CREATE TABLE assessment_forms (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    major_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NULL,
    is_template TINYINT(1) NOT NULL DEFAULT 0,
    title VARCHAR(180) NOT NULL,
    assessor_type VARCHAR(16) NOT NULL,
    uses_time_allocation TINYINT(1) NOT NULL DEFAULT 0,   -- BR-96
    has_attendance TINYINT(1) NOT NULL DEFAULT 0,         -- BR-97
    has_notes TINYINT(1) NOT NULL DEFAULT 0,              -- BR-97
    duplicated_from_form_id BIGINT UNSIGNED NULL,
    locked_at DATETIME NULL,                              -- terkunci setelah ada penilaian terisi (BR-44)
    created_by BIGINT UNSIGNED NOT NULL,
    template_key VARCHAR(40) GENERATED ALWAYS AS
        (CASE WHEN is_template = 1 THEN CONCAT(major_id, ':', assessor_type) ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assessment_form_template (template_key),
    KEY idx_assessment_forms_scope (major_id, academic_year_id, assessor_type),
    CONSTRAINT fk_assessment_forms_major FOREIGN KEY (major_id)
        REFERENCES majors (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_forms_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_forms_source FOREIGN KEY (duplicated_from_form_id)
        REFERENCES assessment_forms (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_forms_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_assessment_form_assessor CHECK (assessor_type IN ('industry', 'defense')),
    CONSTRAINT chk_assessment_form_year CHECK (
        (is_template = 1 AND academic_year_id IS NULL)
        OR (is_template = 0 AND academic_year_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bagian boleh hanya berisi teks penjelas (mis. "UMUM" pada formulir DKV).
CREATE TABLE assessment_sections (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    form_id BIGINT UNSIGNED NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assessment_section_id_form (id, form_id),
    KEY idx_assessment_sections_order (form_id, sort_order),
    CONSTRAINT fk_assessment_sections_form FOREIGN KEY (form_id)
        REFERENCES assessment_forms (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Butir selalu bernilai (0-100). description memuat teks capaian panjang.
CREATE TABLE assessment_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    form_id BIGINT UNSIGNED NOT NULL,
    section_id BIGINT UNSIGNED NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    label VARCHAR(255) NOT NULL,
    description TEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assessment_item_id_form (id, form_id),
    KEY idx_assessment_items_order (section_id, sort_order),
    CONSTRAINT fk_assessment_items_section_form FOREIGN KEY (section_id, form_id)
        REFERENCES assessment_sections (id, form_id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- status: draft | published | archived. Skala tetap 0-100, bobot wajib 100 (dicek saat publish).
CREATE TABLE grading_schemes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    major_id BIGINT UNSIGNED NOT NULL,
    academic_year_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    passing_score DECIMAL(5,2) NULL,
    duplicated_from_scheme_id BIGINT UNSIGNED NULL,
    published_scope_key VARCHAR(100) GENERATED ALWAYS AS
        (CASE WHEN status = 'published'
              THEN CONCAT(academic_year_id, ':', major_id) ELSE NULL END) STORED,
    published_at DATETIME NULL,
    locked_at DATETIME NULL,                              -- terkunci setelah ada nilai akhir difinalkan
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_grading_scheme_published (published_scope_key),
    KEY idx_grading_schemes_scope (major_id, academic_year_id, status),
    CONSTRAINT fk_grading_schemes_major FOREIGN KEY (major_id)
        REFERENCES majors (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_grading_schemes_year FOREIGN KEY (academic_year_id)
        REFERENCES academic_years (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_grading_schemes_source FOREIGN KEY (duplicated_from_scheme_id)
        REFERENCES grading_schemes (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_grading_schemes_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_grading_scheme_status CHECK (status IN ('draft', 'published', 'archived')),
    CONSTRAINT chk_grading_scheme_passing CHECK (passing_score IS NULL OR passing_score BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Sumber komponen (sidang atau industri) ditentukan assessor_type formulirnya.
CREATE TABLE grading_scheme_components (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scheme_id BIGINT UNSIGNED NOT NULL,
    form_id BIGINT UNSIGNED NOT NULL,
    label VARCHAR(120) NOT NULL,
    weight DECIMAL(5,2) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_scheme_component_form (scheme_id, form_id),
    KEY idx_scheme_components_order (scheme_id, sort_order),
    CONSTRAINT fk_scheme_components_scheme FOREIGN KEY (scheme_id)
        REFERENCES grading_schemes (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_scheme_components_form FOREIGN KEY (form_id)
        REFERENCES assessment_forms (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_scheme_component_weight CHECK (weight > 0 AND weight <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 10. SIDANG, PENILAIAN, DAN NILAI AKHIR
-- ---------------------------------------------------------------------------

-- status: scheduled | completed | absent | cancelled. Sidang ulang = baris baru dengan attempt_no + 1.
CREATE TABLE defense_schedules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT UNSIGNED NOT NULL,
    examiner_external_person_id BIGINT UNSIGNED NOT NULL,
    scheduled_date DATE NOT NULL,
    starts_at TIME NOT NULL,
    ends_at TIME NOT NULL,
    room VARCHAR(120) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'scheduled',
    attempt_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
    session_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,  -- urutan tampil siswa dalam satu sesi sidang
    rescheduled_from_id BIGINT UNSIGNED NULL,
    scheduled_by BIGINT UNSIGNED NOT NULL,
    active_application_id BIGINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN status = 'scheduled' THEN application_id ELSE NULL END) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_defense_one_active_schedule (active_application_id),
    UNIQUE KEY uq_defense_attempt (application_id, attempt_no),
    UNIQUE KEY uq_defense_schedule_id_application (id, application_id),
    KEY idx_defense_examiner_conflict (examiner_external_person_id, scheduled_date, starts_at),
    KEY idx_defense_room_conflict (room, scheduled_date, starts_at),
    KEY idx_defense_date_status (scheduled_date, status),
    CONSTRAINT fk_defense_schedule_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_defense_schedule_examiner FOREIGN KEY (examiner_external_person_id)
        REFERENCES external_people (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_defense_schedule_previous FOREIGN KEY (rescheduled_from_id)
        REFERENCES defense_schedules (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_defense_schedule_creator FOREIGN KEY (scheduled_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_defense_schedule_time CHECK (starts_at < ends_at),
    CONSTRAINT chk_defense_schedule_status CHECK (status IN ('scheduled', 'completed', 'absent', 'cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Satu baris = satu siswa dinilai pada satu formulir. Tidak ada draf di server (disubmit utuh).
-- Revisi nilai sidang: locked_at dikosongkan Kaprog; nilai lama berlaku sampai submit ulang (BR-37).
CREATE TABLE assessment_submissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    form_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    assessor_type VARCHAR(16) NOT NULL,
    defense_schedule_id BIGINT UNSIGNED NULL,
    external_person_id BIGINT UNSIGNED NOT NULL,
    external_access_link_id BIGINT UNSIGNED NULL,
    component_score DECIMAL(7,4) NOT NULL,                -- rata-rata butir, presisi penuh (BR-45)
    notes TEXT NULL,                                      -- BR-97
    sick_count SMALLINT UNSIGNED NULL,                    -- BR-97
    permit_count SMALLINT UNSIGNED NULL,
    absent_count SMALLINT UNSIGNED NULL,
    submitted_at DATETIME NOT NULL,
    locked_at DATETIME NULL,
    unlocked_at DATETIME NULL,
    unlocked_by BIGINT UNSIGNED NULL,
    unlock_reason VARCHAR(500) NULL,
    unique_scope_key VARCHAR(60) GENERATED ALWAYS AS
        (CONCAT(form_id, ':', application_id, ':', COALESCE(defense_schedule_id, 0))) STORED,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assessment_submission_scope (unique_scope_key),
    UNIQUE KEY uq_assessment_submission_id_form (id, form_id),
    KEY idx_assessment_submissions_application (application_id, assessor_type),
    KEY idx_assessment_submissions_link (external_access_link_id),
    CONSTRAINT fk_assessment_submissions_form FOREIGN KEY (form_id)
        REFERENCES assessment_forms (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_submissions_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_submissions_defense FOREIGN KEY (defense_schedule_id, application_id)
        REFERENCES defense_schedules (id, application_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_submissions_person FOREIGN KEY (external_person_id)
        REFERENCES external_people (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_submissions_link FOREIGN KEY (external_access_link_id)
        REFERENCES external_access_links (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_submissions_unlocker FOREIGN KEY (unlocked_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_assessment_submission_type CHECK (assessor_type IN ('industry', 'defense')),
    CONSTRAINT chk_assessment_submission_score CHECK (component_score BETWEEN 0 AND 100),
    CONSTRAINT chk_assessment_submission_defense CHECK (
        (assessor_type = 'defense' AND defense_schedule_id IS NOT NULL)
        OR (assessor_type = 'industry' AND defense_schedule_id IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- time_allocation hanya informatif, tidak masuk hitungan (BR-96). remark = kolom KET.
CREATE TABLE assessment_scores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    submission_id BIGINT UNSIGNED NOT NULL,
    form_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    time_allocation DECIMAL(6,2) NULL,
    remark VARCHAR(255) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assessment_score_item (submission_id, item_id),
    CONSTRAINT fk_assessment_scores_submission_form FOREIGN KEY (submission_id, form_id)
        REFERENCES assessment_submissions (id, form_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_assessment_scores_item_form FOREIGN KEY (item_id, form_id)
        REFERENCES assessment_items (id, form_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_assessment_score_range CHECK (score BETWEEN 0 AND 100),
    CONSTRAINT chk_assessment_score_time CHECK (time_allocation IS NULL OR time_allocation >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- component_snapshot: komponen, bobot, dan nilai per komponen saat finalisasi.
-- is_pass NULL bila Skema tidak punya ambang. "Selesai" = nilai berlaku sudah dirilis (BR-47).
CREATE TABLE final_grades (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT UNSIGNED NOT NULL,
    scheme_id BIGINT UNSIGNED NOT NULL,
    version_no SMALLINT UNSIGNED NOT NULL,
    final_score DECIMAL(6,2) NOT NULL,
    is_pass TINYINT(1) NULL,
    component_snapshot JSON NOT NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 1,
    current_application_id BIGINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN is_current = 1 THEN application_id ELSE NULL END) STORED,
    finalized_by BIGINT UNSIGNED NOT NULL,
    finalized_at DATETIME NOT NULL,
    released_by BIGINT UNSIGNED NULL,
    released_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_final_grade_version (application_id, version_no),
    UNIQUE KEY uq_final_grade_current (current_application_id),
    KEY idx_final_grades_release (released_at, is_current),
    CONSTRAINT fk_final_grades_application FOREIGN KEY (application_id)
        REFERENCES applications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_final_grades_scheme FOREIGN KEY (scheme_id)
        REFERENCES grading_schemes (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_final_grades_finalizer FOREIGN KEY (finalized_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_final_grades_releaser FOREIGN KEY (released_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT chk_final_grade_score CHECK (final_score BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 11. KONTEN, PENGATURAN, IMPOR, DAN AUDIT
-- ---------------------------------------------------------------------------

-- FAQ datar tanpa kategori. answer berupa Markdown yang dirender server.
CREATE TABLE faqs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    question VARCHAR(500) NOT NULL,
    answer MEDIUMTEXT NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_faqs_public_order (is_published, sort_order),
    KEY idx_faqs_question (question(100)),
    CONSTRAINT fk_faqs_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Kunci: quota_default, stuck_days, external_link_days, otp_minutes, otp_max_attempts,
-- external_session_hours, defense_slot_minutes, visit_validity_days,
-- letter_number_format.{pengantar,tugas,keterangan}, principal_scan_file_id, retention_enabled.
CREATE TABLE settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    setting_key VARCHAR(120) NOT NULL,
    value_json JSON NOT NULL,
    description VARCHAR(255) NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_settings_key (setting_key),
    CONSTRAINT fk_settings_updater FOREIGN KEY (updated_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Hasil impor (upsert NIS). status: queued | running | done | failed.
CREATE TABLE imports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    import_type VARCHAR(40) NOT NULL,
    source_file_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'queued',
    total_rows INT UNSIGNED NOT NULL DEFAULT 0,
    imported_rows INT UNSIGNED NOT NULL DEFAULT 0,
    failed_rows INT UNSIGNED NOT NULL DEFAULT 0,
    errors_json JSON NULL,
    started_at DATETIME NULL,
    finished_at DATETIME NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_imports_status_created (status, created_at),
    CONSTRAINT fk_imports_source_file FOREIGN KEY (source_file_id)
        REFERENCES files (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_imports_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Append-only: pengguna MySQL aplikasi hanya punya INSERT dan SELECT pada tabel ini.
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_user_id BIGINT UNSIGNED NULL,
    active_role VARCHAR(40) NULL,
    action VARCHAR(100) NOT NULL,
    subject_type VARCHAR(120) NOT NULL,
    subject_id BIGINT UNSIGNED NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    reason TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_audit_subject (subject_type, subject_id, created_at),
    KEY idx_audit_actor_time (actor_user_id, created_at),
    KEY idx_audit_action_time (action, created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id)
        REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------------
-- 12. TABEL FRAMEWORK/PAKET (dibuat migrasi vendor, tidak di sini)
-- ---------------------------------------------------------------------------
-- Laravel: migrations, password_reset_tokens, password_activation_tokens (broker kedua),
--   sessions (standar, termasuk user_id), jobs, job_batches, failed_jobs, cache, cache_locks,
--   notifications.
-- Spatie Permission (teams=false): roles, permissions, model_has_roles, model_has_permissions,
--   role_has_permissions.
-- Laravel Pulse: pulse_values, pulse_entries, pulse_aggregates.
-- Tabel domain di berkas ini: 42.
