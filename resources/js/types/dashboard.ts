export type DashboardTask = {
    label: string;
    value: number;
    href: string;
};

export type StuckRow = {
    kind: string;
    id: number;
    student: string;
    company: string;
    business_days: number;
    href: string;
};

export type DashboardMetrics = {
    applications: Record<string, number>;
    reports: Record<string, number>;
    stuck: number;
};

export type NextStep = {
    status: string | null;
    title: string;
    description: string;
    actionLabel: string;
    actionHref: string;
};

export type FlowStage = {
    key: string;
    label: string;
    state: 'done' | 'current' | 'pending';
};

export type FlowMapData = {
    current: string;
    stages: FlowStage[];
};

export type DashboardNotice = {
    kind: 'info' | 'warning' | 'error';
    title: string;
    description: string;
    href: string;
};

export type DashboardProps = {
    role: string;
    tasks: DashboardTask[];
    metrics: DashboardMetrics | null;
    stuck: StuckRow[];
    stageCounts: Record<string, number>;
    nextStep: NextStep | null;
    flow: FlowMapData | null;
    notices: DashboardNotice[];
    supervisor: { name: string } | null;
    company: { name: string } | null;
    hubinContact: string;
};

export type MonitoringStudent = {
    id: number;
    student_id: number;
    name: string;
    nis: string;
    classroom: string;
    major: string;
    company: string;
    status: string;
};

export type StudentDetail = {
    student: {
        id: number;
        name: string;
        nis: string;
        nisn: string | null;
        classroom: string | null;
        major: string | null;
    };
    application: {
        id: number;
        status: string;
        company: string;
        start_date: string | null;
        end_date: string | null;
        supervisor: string | null;
    } | null;
    report: {
        status: string;
        current_step: number | null;
        steps: {
            step_no: number | null;
            status: string;
            signed_at: string | null;
            signer: string | null;
        }[];
    } | null;
    grade: {
        final_score: string;
        is_pass: boolean | null;
        released_at: string;
    } | null;
    documents: {
        id: number;
        type: string;
        number: string;
        status: string;
        issued_at: string;
        download_url: string;
    }[];
    timeline: {
        action: string;
        status_from: string | null;
        status_to: string | null;
        note: string | null;
        created_at: string | null;
    }[];
    canPrint: boolean;
    printUrl: string | null;
};
