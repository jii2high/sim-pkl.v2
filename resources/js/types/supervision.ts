export type PlottingCandidate = {
    id: number;
    company_period_id: number;
    student: { name: string; nis: string };
    classroom: { id: number; name: string };
    major: { id: number; name: string };
    company: { id: number; name: string; address: string | null };
    suggested_teacher: TeacherOption | null;
};

export type TeacherOption = { id: number; name: string };

export type WorkloadTeacherRow = {
    teacher: TeacherOption;
    count: number;
    cap: number;
    remaining: number;
    at_cap: boolean;
};

export type WorkloadRow = {
    company_period_id: number;
    company: { id: number; name: string };
    teachers: WorkloadTeacherRow[];
};

export type VisitationTeacherOption = {
    company_period_id: number;
    teacher: TeacherOption;
};

export type VisitationCompany = {
    id: number;
    name: string;
    address: string | null;
};

export type VisitationDocument = {
    id: number;
    url: string;
    uploaded_at: string | null;
};

export type VisitationLetter = {
    id: number;
    number: string;
    status: string;
    company_period_id: number;
    company: { id: number; name: string; address: string | null } | null;
    supervisor: TeacherOption | null;
    issued_at: string | null;
    valid_from: string | null;
    valid_until: string | null;
    is_active: boolean;
    remaining_days: number | null;
    download_url: string;
    documents: VisitationDocument[];
    members: { name: string; nis: string; classroom: string }[];
};

export type SupervisorLetter = {
    id: number;
    type: string;
    number: string;
    status: string;
    company_period_id: number | null;
    company: { id: number; name: string } | null;
    supervisor: TeacherOption | null;
    issued_at: string | null;
    valid_from: string | null;
    valid_until: string | null;
    is_active: boolean;
    remaining_days: number | null;
    download_url: string;
    members: { name: string; nis: string; classroom: string }[];
};

export type GuidanceEntry = {
    id: number;
    student_note: string | null;
    teacher_feedback: string | null;
    uploaded_at: string;
    replied_at: string | null;
    archived_at: string | null;
    student_file: GuidanceFile | null;
    feedback_file: GuidanceFile | null;
};

export type GuidanceFile = {
    name: string;
    extension: string;
    url: string;
    preview_url: string;
};

export type GuidanceSummary = {
    replied_count: number;
    required: number;
    can_mark_final: boolean;
    final_part_marked_at: string | null;
};

export type GuidanceThread = {
    application_id: number;
    company: string;
    supervisor: string | null;
    summary: GuidanceSummary;
    entries: GuidanceEntry[];
};

export type GuidanceStudentRow = {
    application_id: number;
    student: { name: string; nis: string };
    classroom: string;
    major: string;
    company: string;
    replied_count: number;
    required: number;
    latest_at: string | null;
    awaiting_feedback: boolean;
};
