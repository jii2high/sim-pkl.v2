export type ApplicationCompany = {
    id: number;
    name: string;
    address: string | null;
};

export type ApplicationContact = ApplicationCompany & {
    email: string | null;
    website: string | null;
    phone: string | null;
    contact_name: string | null;
    contact_phone: string | null;
};

export type ApplicationListItem = {
    id: number;
    status: string;
    company: ApplicationCompany;
    major: { id: number; name: string };
    classroom: { id: number; name: string };
    submitted_at: string | null;
    last_rejection_note: string | null;
    can: {
        cancel: boolean;
        revise: boolean;
    };
};

export type ApplicationHistoryItem = {
    id: number;
    actor_name: string | null;
    actor_role: string | null;
    action: string;
    status_from: string | null;
    status_to: string | null;
    note: string | null;
    created_at: string | null;
};

export type ApplicationGroup = {
    id: number;
    member_count: number;
    letter_issued: boolean;
    closed_at: string | null;
};

export type ApplicationDetail = ApplicationListItem & {
    company_period_id: number;
    company: ApplicationContact;
    student: { name: string; nis: string };
    histories: ApplicationHistoryItem[];
    introduction_group: ApplicationGroup | null;
    quota: { filled: number; quota: number };
    letter: ApplicationLetterState;
    company_reply: ApplicationReplyState;
    pkl_dates: ApplicationPklDates;
};

export type ApplicationLetterState = {
    delivered_at: string | null;
    can_mark_delivered: boolean;
};

export type ApplicationReplyState = {
    uploaded_at: string | null;
    file_id: string | null;
    view_url: string | null;
    can_upload: boolean;
};

export type ApplicationPklDates = {
    start: string | null;
    end: string | null;
    can_edit: boolean;
};

export type AcceptanceCard = {
    id: number;
    status: string;
    student: { name: string; nis: string };
    classroom: { id: number; name: string };
    major: { id: number; name: string };
    company: { id: number; name: string; address: string | null };
    company_reply: { uploaded_at: string | null; view_url: string | null };
    quota: { filled: number; quota: number; exceedable: boolean };
    dates: { start: string | null; end: string | null };
    can: {
        accept: boolean;
        accept_reason: string | null;
        reject: boolean;
        no_reply: boolean;
        withdraw: boolean;
    };
};

export type CompanyOption = {
    id: number;
    name: string;
    address: string | null;
    company_period_id: number | null;
    remaining_quota: number;
};

export type SimilarCompany = {
    id: number;
    name: string;
    address: string | null;
    match: string;
    score: number;
};

export type CompanySearchResponse = {
    data: CompanyOption[];
    similar: SimilarCompany[];
};

export type VerificationCard = {
    id: number;
    status: string;
    student: { name: string; nis: string };
    classroom: { id: number; name: string };
    major: { id: number; name: string };
    company: { id: number; name: string; address: string | null };
    submitted_at: string | null;
    last_rejection_note: string | null;
    quota: { filled: number; quota: number };
    can: { approve: boolean; reject: boolean };
};

export type GateCounts = {
    waiting: number;
    approved: number;
};
