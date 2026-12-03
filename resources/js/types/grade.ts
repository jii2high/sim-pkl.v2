export type GradeComponentState = {
    label: string;
    assessor_type: 'industry' | 'defense';
    form_id: number;
    form_title: string;
    present: boolean;
};

export type UnlockableSubmission = {
    submission_id: number;
    examiner: string | null;
    attempt_no: number | null;
};

export type GradeRow = {
    application_id: number;
    student: string | null;
    classroom: string | null;
    major_id: number;
    major_name: string;
    academic_year_id: number;
    academic_year_name: string;
    components: GradeComponentState[];
    missing: string[];
    can_finalize: boolean;
    final_score: string | null;
    is_pass: boolean | null;
    released_at: string | null;
    unlockable: UnlockableSubmission[];
};

export type GradeSnapshotComponent = {
    label: string;
    assessor_type: string;
    weight: string;
    score: string;
};

export type StudentGrade = {
    grade: {
        final_score: string;
        is_pass: boolean | null;
        components: GradeSnapshotComponent[];
    } | null;
    status: string;
};
