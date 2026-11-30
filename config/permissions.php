<?php

/*
|--------------------------------------------------------------------------
| Role to permission map (TRD §7.2, translating PRD §3)
|--------------------------------------------------------------------------
|
| Keyed by App\Enums\Role value. Each entry is `ability => scope`:
|
|   all    = ✓  the role may perform the ability on its whole data scope
|   scoped = ✓* the role may perform it only on the scope Policy/visibleTo
|                 narrows to (own records, class, or major)
|
| An ability not listed for a role is denied for that role. Spatie syncs
| these names into `permissions`; the scope marker is read by Policy and
| query scopes, never by Spatie.
|
*/

return [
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
