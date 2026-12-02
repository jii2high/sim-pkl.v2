export type ExternalLink = {
    id: number;
    purpose: string;
    expires_at: string;
};

export type ExternalLinkPerson = {
    id: number;
    name: string;
    email: string;
    organization: string | null;
    links: ExternalLink[];
};

export type IssuedExternalLink = {
    person: string;
    url: string;
};

export type SignerReportItem = {
    id: number;
    student: string;
    company: string;
    step_no: number | null;
    version_no: number;
    latest_note: string | null;
    preview_url: string | null;
};

export type FallbackReport = {
    id: number;
    student: string;
    company: string;
    step_no: number | null;
    version_no: number;
    signer: string | null;
};
