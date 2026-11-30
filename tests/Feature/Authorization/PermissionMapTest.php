<?php

use App\Enums\Role;

/*
 * The expected map is the TRD §7.2 permission table, which translates the
 * PRD §3 action matrix (✓ = "all", ✓* = "scoped"). Each group below is the
 * permission set behind one or more PRD §3 rows:
 *
 *   siswa           -> rows 1, 2, and "unggah bimbingan / laporan"
 *   wali_kelas      -> row "TTD gate"
 *   guru_pembimbing -> rows "feedback/ACC", "dokumentasi visitasi"
 *   kaprog          -> rows "verifikasi/terima/tolak", "tandai mundur",
 *                      "plotting & surat tugas", "TTD 2", "formulir/skema",
 *                      "jadwal sidang & nilai"
 *   hubin           -> rows surat, scan TTD, fallback, pengaturan/master/akun,
 *                      impor, FAQ, ekspor, audit, kuota
 *   kepala_sekolah  -> row "TTD 5"
 *   link.reissue / industry_assessment.link / assessment_form.print are the
 *   three shared ✓* rows.
 */
it('M1.3-1: maps every role to exactly the PRD §3 permission matrix', function () {
    $expected = [
        'siswa' => [
            'application.create' => 'scoped',
            'application.cancel' => 'scoped',
            'application.mark_delivered' => 'scoped',
            'company_reply.upload' => 'scoped',
            'guidance.upload' => 'scoped',
            'report.upload' => 'scoped',
        ],
        'wali_kelas' => [
            'gate.approve' => 'scoped',
        ],
        'guru_pembimbing' => [
            'guidance.feedback' => 'scoped',
            'report.approve.step1' => 'scoped',
            'visitation.document.upload' => 'scoped',
            'link.reissue' => 'scoped',
            'industry_assessment.link' => 'scoped',
            'assessment_form.print' => 'scoped',
        ],
        'kaprog' => [
            'application.verify' => 'scoped',
            'application.accept' => 'scoped',
            'application.reject_company' => 'scoped',
            'application.mark_no_reply' => 'scoped',
            'application.mark_withdrawn' => 'scoped',
            'plotting.manage' => 'scoped',
            'visitation.issue' => 'scoped',
            'report.approve.step2' => 'scoped',
            'defense.schedule' => 'scoped',
            'grade.finalize' => 'scoped',
            'grade.release' => 'scoped',
            'grade.unlock' => 'scoped',
            'form.manage' => 'scoped',
            'scheme.manage' => 'scoped',
            'link.reissue' => 'scoped',
            'industry_assessment.link' => 'scoped',
            'assessment_form.print' => 'scoped',
        ],
        'hubin' => [
            'letter.issue' => 'all',
            'letter.revoke_reissue' => 'all',
            'principal_scan.upload' => 'all',
            'fallback.sign' => 'all',
            'settings.manage' => 'all',
            'master.manage' => 'all',
            'staff.assign' => 'all',
            'import.run' => 'all',
            'export.run' => 'all',
            'audit.view' => 'all',
            'content.manage' => 'all',
            'quota.manage' => 'all',
            'link.reissue' => 'all',
            'assessment_form.print' => 'all',
        ],
        'kepala_sekolah' => [
            'report.approve.step5' => 'all',
        ],
    ];

    expect(config('permissions'))->toEqual($expected);
})->group('M1.3-1');

it('M1.3-1: configures exactly the six enum roles', function () {
    $roles = array_map(static fn (Role $role): string => $role->value, Role::cases());

    expect(array_keys(config('permissions')))->toEqualCanonicalizing($roles);
})->group('M1.3-1');
