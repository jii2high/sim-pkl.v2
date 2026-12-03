export type AcademicYearOption = {
    id: number;
    name: string;
};

export type AuditLogRow = {
    id: number;
    created_at: string;
    actor: string | null;
    actor_user_id: number | null;
    active_role: string | null;
    action: string;
    subject_type: string;
    subject_id: number | null;
    reason: string | null;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    meta: {
        current_page: number;
        last_page: number;
        total: number;
    };
};
