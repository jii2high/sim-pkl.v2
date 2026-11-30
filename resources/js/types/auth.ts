export type RoleKey =
    | 'siswa'
    | 'wali_kelas'
    | 'guru_pembimbing'
    | 'kaprog'
    | 'hubin'
    | 'kepala_sekolah';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Roles the account holds; the active one may be switched. */
    roles: RoleKey[];
    activeRole: RoleKey | null;
};
