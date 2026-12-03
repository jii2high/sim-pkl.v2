export type LetterGroupMember = {
    id: number;
    name: string;
    nis: string;
    major: string;
    classroom: string;
};

export type LetterGroup = {
    id: number;
    company: string;
    company_address: string | null;
    academic_year: string;
    closed: boolean;
    members: LetterGroupMember[];
};

export type LetterMember = {
    id: number;
    name: string;
    nis: string;
};

export type IssuedLetter = {
    id: number;
    number: string;
    status: string;
    issued_at: string;
    company: string | null;
    group_id: number | null;
    replaced_by: string | null;
    download_url: string;
    members: LetterMember[];
};

export type PrincipalScan = {
    name: string;
    url: string;
};

export type StudentDocument = {
    id: number;
    type: string;
    number: string;
    status: string;
    issued_at: string;
    replaced_by: string | null;
    download_url: string;
};

export type CertificableStudent = {
    id: number;
    student: string;
    nis: string;
    classroom: string;
    major: string;
    company: string;
    final_score: string;
    is_pass: boolean | null;
};

export type CompletionLetter = {
    id: number;
    number: string;
    status: string;
    issued_at: string;
    student: string | null;
    nis: string | null;
    classroom: string | null;
    major: string | null;
    company: string | null;
    final_score: string | null;
    is_pass: boolean | null;
    replaced_by: string | null;
    download_url: string;
};
