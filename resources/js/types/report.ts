export type ReportFile = {
    name: string;
    extension: string;
    url: string;
    preview_url: string;
};

export type ReportVersion = {
    id: number;
    version_no: number;
    uploaded_at: string;
    sha256: string;
    file: ReportFile | null;
};

export type ReportApprovalStatus = 'waiting' | 'approved' | 'rejected';

export type ReportApproval = {
    step_no: number;
    status: ReportApprovalStatus;
    method: string | null;
    signed_at: string | null;
    signer: string | null;
    signed_version_no: number | null;
    note: string | null;
};

export type ReportDetail = {
    id: number;
    status: string;
    current_step: number | null;
    final_part_marked_at: string | null;
    legit_at: string | null;
    latest_note: string | null;
    approval_sheet_url: string | null;
    versions: ReportVersion[];
    approvals: ReportApproval[];
};

export type ReportApplication = {
    id: number;
    status: string;
    company: string;
};

export type ReportQueueItem = {
    id: number;
    student: { name: string; nis: string };
    classroom: string;
    major: string;
    company: string;
    status: string;
    current_step: number | null;
    version_no: number | null;
    latest_note: string | null;
    legit_at: string | null;
};

export type KaprogReportRow = {
    id: number;
    student: { name: string; nis: string };
    classroom: string;
    major: string;
    company: string;
    status: string;
    current_step: number | null;
    step_role: string | null;
    version_no: number | null;
    latest_note: string | null;
    stuck: boolean;
    file: ReportFile | null;
    can_review: boolean;
};

export type ReportSignatureRow = {
    step_no: number;
    label: string;
    name: string | null;
    version_no: number | null;
    signed_at: string | null;
    method: string | null;
};

export type ReportVerificationResult =
    | {
          found: true;
          student: string;
          company: string;
          legit_at: string | null;
          final_version_no: number | null;
          signatures: ReportSignatureRow[];
      }
    | { found: false };
