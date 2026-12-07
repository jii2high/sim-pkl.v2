export type DefensePoolRow = {
    application_id: number;
    student: string | null;
    classroom: string | null;
    report_legit: boolean;
    scheme_published: boolean;
    examiner_assigned: boolean;
    industry_assessed: boolean;
    can_schedule: boolean;
};

export type DefenseScheduleRow = {
    id: number;
    application_id: number;
    student: string | null;
    classroom: string | null;
    examiner: string | null;
    examiner_external_person_id: number;
    scheduled_date: string;
    starts_at: string;
    ends_at: string;
    room: string;
    status: 'scheduled' | 'completed' | 'absent' | 'cancelled';
    attempt_no: number;
    session_order: number;
    has_conflict: boolean;
};

export type DefenseSessionRow = {
    id: number;
    date: string;
    starts_at: string;
    ends_at: string;
    room: string;
    examiner: string;
    student_count: number;
    has_conflict: boolean;
    day_no: number;
    session_no: number;
};

export type DefenseSessionStudent = {
    id: number;
    student: string;
    nis: string;
    classroom: string | null;
};

export type ExaminerOption = {
    id: number;
    full_name: string;
    organization: string | null;
};

export type ExaminerListItem = {
    id: number;
    student: string;
    company: string;
    scheduled_date: string;
    starts_at: string;
    room: string;
    status: string;
    scored: boolean;
};

export type ExaminerFormSection = {
    id: number;
    title: string;
    description: string | null;
    items: { id: number; label: string; description: string | null }[];
};

export type ExaminerForm = {
    id: number;
    title: string;
    uses_time_allocation: boolean;
    sections: ExaminerFormSection[];
};

export type StudentDefense = {
    schedule: {
        id: number;
        examiner: string;
        scheduled_date: string;
        starts_at: string;
        ends_at: string;
        room: string;
        status: string;
        attempt_no: number;
    } | null;
    readiness: {
        report_legit: boolean;
        scheme_published: boolean;
        examiner_assigned: boolean;
    } | null;
};
