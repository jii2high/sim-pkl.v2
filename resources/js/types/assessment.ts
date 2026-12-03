export type AssessorType = 'industry' | 'defense';

export type AssessmentItem = {
    id: number;
    sort_order: number;
    label: string;
    description: string | null;
};

export type AssessmentSection = {
    id: number;
    sort_order: number;
    title: string;
    description: string | null;
    items: AssessmentItem[];
};

export type AssessmentForm = {
    id: number;
    major_id: number;
    major_name?: string;
    academic_year_id: number | null;
    academic_year_name?: string | null;
    is_template: boolean;
    title: string;
    assessor_type: AssessorType;
    uses_time_allocation: boolean;
    has_attendance: boolean;
    has_notes: boolean;
    duplicated_from_form_id: number | null;
    locked_at: string | null;
    updated_at?: string | null;
    submissions_count?: number;
    sections: AssessmentSection[];
};

export type MajorOption = {
    id: number;
    code: string;
    name: string;
};

export type GradingSchemeStatus = 'draft' | 'published' | 'archived';

export type SchemeComponent = {
    id?: number;
    form_id: number;
    form_title?: string | null;
    assessor_type?: AssessorType | null;
    label: string;
    weight: string;
    sort_order?: number;
};

export type GradingScheme = {
    id: number;
    major_id: number;
    major_name?: string;
    academic_year_id: number;
    academic_year_name?: string;
    status: GradingSchemeStatus;
    passing_score: string | null;
    duplicated_from_scheme_id: number | null;
    published_at: string | null;
    locked_at: string | null;
    updated_at?: string | null;
    final_grades_count?: number;
    components: SchemeComponent[];
};

export type IndustryAssessmentGroup = {
    company_period_id: number;
    company_name: string | null;
    major_id: number;
    major_name: string;
    student_count: number;
    assessed_count: number;
    window_start: string | null;
    window_open: boolean;
    has_form: boolean;
    form_title: string | null;
    signer_verified: boolean;
    has_active_link: boolean;
    link_expires_at: string | null;
};

export type IndustryMatrixItem = {
    id: number;
    label: string;
    description: string | null;
};

export type IndustryMatrixSection = {
    id: number;
    title: string;
    description: string | null;
    items: IndustryMatrixItem[];
};

export type IndustryMatrixForm = {
    id: number;
    title: string;
    uses_time_allocation: boolean;
    has_attendance: boolean;
    has_notes: boolean;
    sections: IndustryMatrixSection[];
};

export type IndustryMatrixStudent = {
    application_id: number;
    name: string | null;
    nis: string | null;
    classroom: string | null;
};

export type YearOption = {
    id: number;
    name: string;
    is_current: boolean;
};
