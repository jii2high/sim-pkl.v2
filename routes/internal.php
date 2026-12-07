<?php

use App\Http\Controllers\Documents\ApprovalSheetController;
use App\Http\Controllers\Documents\AssessmentFormController as AssessmentFormPrintController;
use App\Http\Controllers\Documents\LetterDownloadController;
use App\Http\Controllers\Hubin\AcademicYear\AcademicYearController;
use App\Http\Controllers\Hubin\AcademicYear\ImportController;
use App\Http\Controllers\Hubin\Account\AccountController;
use App\Http\Controllers\Hubin\Account\StaffAccountController;
use App\Http\Controllers\Hubin\Account\StudentAccountController;
use App\Http\Controllers\Hubin\CompletionLetterController;
use App\Http\Controllers\Hubin\ExternalLinkController;
use App\Http\Controllers\Hubin\FallbackController;
use App\Http\Controllers\Hubin\FaqController as HubinFaqController;
use App\Http\Controllers\Hubin\IntroductionLetterController;
use App\Http\Controllers\Hubin\MasterData\AcademicController;
use App\Http\Controllers\Hubin\MasterData\CompanyController;
use App\Http\Controllers\Hubin\MasterData\CompanyProposalController as HubinCompanyProposalController;
use App\Http\Controllers\Hubin\MasterData\ExaminerController;
use App\Http\Controllers\Hubin\MasterData\SignerController;
use App\Http\Controllers\Hubin\PersuratanController;
use App\Http\Controllers\Hubin\ReportController as HubinReportController;
use App\Http\Controllers\Hubin\TindakLanjutController;
use App\Http\Controllers\Kaprog\ApplicationAcceptanceController;
use App\Http\Controllers\Kaprog\ApplicationVerificationController;
use App\Http\Controllers\Kaprog\Assessment\FormController as AssessmentFormController;
use App\Http\Controllers\Kaprog\Assessment\SchemeController as AssessmentSchemeController;
use App\Http\Controllers\Kaprog\DefenseDocumentController as KaprogDefenseDocumentController;
use App\Http\Controllers\Kaprog\DefenseScheduleController as KaprogDefenseScheduleController;
use App\Http\Controllers\Kaprog\DefenseSessionController as KaprogDefenseSessionController;
use App\Http\Controllers\Kaprog\GradeController as KaprogGradeController;
use App\Http\Controllers\Kaprog\PlottingController;
use App\Http\Controllers\Kaprog\ReportQueueController as KaprogReportQueueController;
use App\Http\Controllers\Kaprog\VisitationController;
use App\Http\Controllers\Principal\SignatureController as PrincipalSignatureController;
use App\Http\Controllers\Shared\ApplicationPageController;
use App\Http\Controllers\Shared\AssessmentPageController;
use App\Http\Controllers\Shared\AssignmentLetterPageController;
use App\Http\Controllers\Shared\DefensePageController;
use App\Http\Controllers\Shared\GuidancePageController;
use App\Http\Controllers\Shared\ReportPageController;
use App\Http\Controllers\Shared\StudentDetailController;
use App\Http\Controllers\Student\ApplicationController as StudentApplicationController;
use App\Http\Controllers\Student\CompanyProposalController as StudentCompanyProposalController;
use App\Http\Controllers\Student\CompanySearchController;
use App\Http\Controllers\Student\DocumentController;
use App\Http\Controllers\Student\GradeController as StudentGradeController;
use App\Http\Controllers\Student\GuidanceController as StudentGuidanceController;
use App\Http\Controllers\Student\ReportController as StudentReportController;
use App\Http\Controllers\Teacher\GuidanceController as TeacherGuidanceController;
use App\Http\Controllers\Teacher\IndustryAssessmentController as TeacherIndustryAssessmentController;
use App\Http\Controllers\Teacher\ReportApprovalController as TeacherReportApprovalController;
use App\Http\Controllers\Teacher\VisitationDocumentController;
use App\Http\Controllers\Walas\GateController;
use App\Http\Controllers\Walas\MonitoringController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Internal (authenticated) routes
|--------------------------------------------------------------------------
|
| Each module adds its own group. URLs stay Indonesian; route names are stable
| and are what Wayfinder generates the client helpers from. `active_role`
| re-validates the session role, and `can:` enforces the permission map.
|
*/

Route::middleware(['auth', 'active_role', 'can:master.manage'])->group(function (): void {
    Route::get('master-data', [AcademicController::class, 'index'])->name('master-data.index');

    Route::post('master-data/jurusan', [AcademicController::class, 'storeMajor'])
        ->name('master-data.majors.store');
    Route::put('master-data/jurusan/{major}', [AcademicController::class, 'updateMajor'])
        ->name('master-data.majors.update');

    Route::post('master-data/kelas', [AcademicController::class, 'storeClass'])
        ->name('master-data.classes.store');
    Route::put('master-data/kelas/{classroom}', [AcademicController::class, 'updateClass'])
        ->name('master-data.classes.update');

    Route::post('master-data/perusahaan', [CompanyController::class, 'store'])
        ->name('master-data.companies.store');
    Route::put('master-data/perusahaan/{company}', [CompanyController::class, 'update'])
        ->name('master-data.companies.update');
    Route::post('master-data/perusahaan/gabung', [CompanyController::class, 'merge'])
        ->name('master-data.companies.merge');

    Route::post('master-data/usulan/{proposal}/setujui', [HubinCompanyProposalController::class, 'approve'])
        ->name('master-data.proposals.approve');
    Route::post('master-data/usulan/{proposal}/tolak', [HubinCompanyProposalController::class, 'reject'])
        ->name('master-data.proposals.reject');

    Route::post('master-data/signer', [SignerController::class, 'store'])
        ->name('master-data.signers.store');
    Route::patch('master-data/signer/{signer}/verifikasi', [SignerController::class, 'verify'])
        ->name('master-data.signers.verify');

    Route::post('master-data/penguji', [ExaminerController::class, 'store'])
        ->name('master-data.examiners.store');
    Route::put('master-data/penguji/{examiner}', [ExaminerController::class, 'update'])
        ->name('master-data.examiners.update');

    Route::get('tahun-ajaran', [AcademicYearController::class, 'index'])
        ->name('academic-years.index');
    Route::post('tahun-ajaran', [AcademicYearController::class, 'store'])
        ->name('academic-years.store');
    Route::put('tahun-ajaran/{academicYear}', [AcademicYearController::class, 'update'])
        ->name('academic-years.update');
    Route::patch('tahun-ajaran/{academicYear}/kunci', [AcademicYearController::class, 'lock'])
        ->name('academic-years.lock');
    Route::delete('tahun-ajaran/{academicYear}', [AcademicYearController::class, 'destroy'])
        ->name('academic-years.destroy');
});

Route::middleware(['auth', 'active_role', 'can:staff.assign'])->group(function (): void {
    Route::post('master-data/penugasan', [AcademicController::class, 'storeAssignment'])
        ->name('master-data.assignments.store');
    Route::patch('master-data/penugasan/{assignment}/akhiri', [AcademicController::class, 'endAssignment'])
        ->name('master-data.assignments.end');
});

Route::middleware(['auth', 'active_role', 'can:master.manage'])->group(function (): void {
    Route::get('akun', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('akun/undangan', [AccountController::class, 'invite'])->name('accounts.invite');

    Route::post('akun/siswa', [StudentAccountController::class, 'store'])
        ->name('accounts.students.store');
    Route::put('akun/siswa/{student}', [StudentAccountController::class, 'update'])
        ->name('accounts.students.update');
    Route::patch('akun/siswa/{student}/status', [StudentAccountController::class, 'status'])
        ->name('accounts.students.status');
    Route::post('akun/siswa/{student}/undangan', [StudentAccountController::class, 'invite'])
        ->name('accounts.students.invite');

    Route::post('akun/staf', [StaffAccountController::class, 'store'])
        ->name('accounts.staff.store');
    Route::put('akun/staf/{staff}', [StaffAccountController::class, 'update'])
        ->name('accounts.staff.update');
    Route::patch('akun/staf/{staff}/status', [StaffAccountController::class, 'status'])
        ->name('accounts.staff.status');
    Route::post('akun/staf/{staff}/undangan', [StaffAccountController::class, 'invite'])
        ->name('accounts.staff.invite');
});

Route::middleware(['auth', 'active_role', 'can:import.run'])->group(function (): void {
    Route::post('tahun-ajaran/impor/siswa', [ImportController::class, 'storeStudents'])
        ->name('academic-years.import.students');
    Route::post('tahun-ajaran/impor/staf', [ImportController::class, 'storeStaff'])
        ->name('academic-years.import.staff');
    Route::post('master-data/perusahaan/impor', [CompanyController::class, 'import'])
        ->name('master-data.companies.import');
});

Route::middleware(['auth', 'active_role', 'can:quota.manage'])->group(function (): void {
    Route::post('master-data/kuota', [CompanyController::class, 'quota'])
        ->name('master-data.quota.set');
});

Route::middleware(['auth', 'active_role', 'can:content.manage'])->group(function (): void {
    Route::get('kelola-faq', [HubinFaqController::class, 'index'])
        ->name('kelola-faq.index');
    Route::post('kelola-faq', [HubinFaqController::class, 'store'])
        ->name('kelola-faq.store');
    Route::put('kelola-faq/{faq}', [HubinFaqController::class, 'update'])
        ->name('kelola-faq.update');
    Route::delete('kelola-faq/{faq}', [HubinFaqController::class, 'destroy'])
        ->name('kelola-faq.destroy');
});

// M3 — applications. `/pengajuan` is shared by Siswa and Kaprog; the page
// controller picks the screen. `pengajuan/perusahaan` must stay above
// `pengajuan/{application}`, otherwise "perusahaan" binds as an id.
Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('pengajuan', ApplicationPageController::class)
        ->name('applications.index');
});

Route::middleware(['auth', 'active_role', 'can:application.create'])->group(function (): void {
    Route::get('pengajuan/perusahaan', CompanySearchController::class)
        ->name('applications.companies');
    Route::post('pengajuan/perusahaan-baru', [StudentCompanyProposalController::class, 'store'])
        ->name('applications.proposals.store');
    Route::get('pengajuan/{application}', [StudentApplicationController::class, 'show'])
        ->name('applications.show');
    Route::post('pengajuan', [StudentApplicationController::class, 'store'])
        ->name('applications.store');
    Route::patch('pengajuan/{application}/revisi', [StudentApplicationController::class, 'revise'])
        ->name('applications.revise');
});

Route::middleware(['auth', 'active_role', 'can:application.cancel'])->group(function (): void {
    Route::patch('pengajuan/{application}/batalkan', [StudentApplicationController::class, 'cancel'])
        ->name('applications.cancel');
});

// M3.2 — Kaprog verification and the Walas gate. Approval rows are scoped in
// the Policy; the route permission only proves the role may verify at all.
Route::middleware(['auth', 'active_role', 'can:application.verify'])->group(function (): void {
    Route::patch('pengajuan/{application}/verifikasi', [ApplicationVerificationController::class, 'approve'])
        ->name('applications.verify.approve');
    Route::patch('pengajuan/{application}/verifikasi/tolak', [ApplicationVerificationController::class, 'reject'])
        ->name('applications.verify.reject');
});

Route::middleware(['auth', 'active_role', 'can:gate.approve'])->group(function (): void {
    Route::get('gate-ttd', [GateController::class, 'index'])
        ->name('gate-ttd.index');
    Route::post('gate-ttd/setujui', [GateController::class, 'approveMany'])
        ->name('gate-ttd.approve-many');
    Route::patch('gate-ttd/{application}/setujui', [GateController::class, 'approve'])
        ->name('gate-ttd.approve');
    Route::patch('gate-ttd/{application}/tolak', [GateController::class, 'reject'])
        ->name('gate-ttd.reject');
});

// M5.1 — acceptance and closure. The student marks the cover letter delivered
// and uploads the company reply; Kaprog accepts (soft quota), rejects, closes
// without a reply, marks a withdrawal, and edits the BR-18 dates.
Route::middleware(['auth', 'active_role', 'can:application.mark_delivered'])->group(function (): void {
    Route::patch('pengajuan/{application}/serah-terima-surat', [StudentApplicationController::class, 'markDelivered'])
        ->name('applications.letter.delivered');
});

Route::middleware(['auth', 'active_role', 'can:company_reply.upload'])->group(function (): void {
    Route::post('pengajuan/{application}/balasan', [StudentApplicationController::class, 'uploadReply'])
        ->name('applications.reply.upload');
});

Route::middleware(['auth', 'active_role', 'can:application.accept'])->group(function (): void {
    Route::patch('pengajuan/{application}/terima', [ApplicationAcceptanceController::class, 'accept'])
        ->name('applications.accept');
    Route::patch('pengajuan/{application}/tanggal-pkl', [ApplicationAcceptanceController::class, 'updateDates'])
        ->name('applications.dates.update');
});

Route::middleware(['auth', 'active_role', 'can:application.reject_company'])->group(function (): void {
    Route::patch('pengajuan/{application}/tolak-perusahaan', [ApplicationAcceptanceController::class, 'rejectCompany'])
        ->name('applications.reject-company');
});

Route::middleware(['auth', 'active_role', 'can:application.mark_no_reply'])->group(function (): void {
    Route::patch('pengajuan/{application}/tidak-ada-balasan', [ApplicationAcceptanceController::class, 'markNoReply'])
        ->name('applications.no-reply');
});

Route::middleware(['auth', 'active_role', 'can:application.mark_withdrawn'])->group(function (): void {
    Route::patch('pengajuan/{application}/mundur', [ApplicationAcceptanceController::class, 'withdraw'])
        ->name('applications.withdraw');
});

// M5.2 — plotting and assignment letters. `/surat-tugas` is shared by Kaprog
// and the supervising teacher; the page controller picks the screen.
Route::middleware(['auth', 'active_role', 'can:plotting.manage'])->group(function (): void {
    Route::get('plotting', [PlottingController::class, 'index'])
        ->name('plotting.index');
    Route::post('plotting', [PlottingController::class, 'assign'])
        ->name('plotting.assign');
    Route::patch('plotting/{application}/ganti-guru', [PlottingController::class, 'replace'])
        ->name('plotting.replace');
});

Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('surat-tugas', AssignmentLetterPageController::class)
        ->name('surat-tugas.index');
});

// M5.4 — visitation. Kaprog issues the letter; the issuing teacher uploads the
// documentation. Expiry is read-time only (M5.4-1).
Route::middleware(['auth', 'active_role', 'can:visitation.issue'])->group(function (): void {
    Route::post('surat-tugas-visitasi', [VisitationController::class, 'store'])
        ->name('visitation.store');
});

Route::middleware(['auth', 'active_role', 'can:visitation.document.upload'])->group(function (): void {
    Route::post('surat-tugas/{letter}/dokumentasi', [VisitationDocumentController::class, 'store'])
        ->name('visitation.document.store');
});

// M5.3 — guidance. `/bimbingan` is shared by Siswa and GuruPembimbing; the page
// controller picks the screen. The teacher detail reuses the same entries.
Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('bimbingan', GuidancePageController::class)
        ->name('guidance.index');
    Route::get('bimbingan/siswa/{application}', [TeacherGuidanceController::class, 'show'])
        ->name('guidance.show');
});

Route::middleware(['auth', 'active_role', 'can:guidance.upload'])->group(function (): void {
    Route::post('bimbingan', [StudentGuidanceController::class, 'store'])
        ->name('guidance.store');
    Route::post('bimbingan/bagian-akhir', [StudentGuidanceController::class, 'markFinalPart'])
        ->name('guidance.final-part');
});

Route::middleware(['auth', 'active_role', 'can:guidance.feedback'])->group(function (): void {
    Route::post('bimbingan/{entry}/feedback', [TeacherGuidanceController::class, 'storeFeedback'])
        ->name('guidance.feedback');
});

// M4 — persuratan. Hubin issues the introduction letters; the download route
// is shared with Dokumen Saya (4.3) and delegates the data scope to
// LetterPolicy.
Route::middleware(['auth', 'active_role', 'can:letter.issue'])->group(function (): void {
    Route::get('persuratan', [PersuratanController::class, 'index'])
        ->name('persuratan.index');
    Route::post('persuratan/surat-pengantar', [IntroductionLetterController::class, 'store'])
        ->name('persuratan.introduction.store');
    Route::post('persuratan/surat-pengantar/seri', [IntroductionLetterController::class, 'storeSeries'])
        ->name('persuratan.introduction.series');

    // M8.1 — Surat Keterangan PKL for students whose final grade is released.
    Route::post('persuratan/surat-keterangan/{application}', [CompletionLetterController::class, 'store'])
        ->name('persuratan.completion.store');
});

Route::middleware(['auth', 'active_role', 'can:letter.revoke_reissue'])->group(function (): void {
    Route::post('persuratan/surat-pengantar/{group}/batalkan', [IntroductionLetterController::class, 'cancel'])
        ->name('persuratan.introduction.cancel');
    Route::post('persuratan/surat-keterangan/{letter}/terbit-ulang', [CompletionLetterController::class, 'reissue'])
        ->name('persuratan.completion.reissue');
});

Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('dokumen/{letter}/unduh', LetterDownloadController::class)
        ->name('letters.download');

    Route::get('dokumen-saya', [DocumentController::class, 'index'])
        ->name('documents.index');
});

// M6.1 — final report and the 5-TTD chain. `/laporan` is the shared shell; the
// student uploads and revises here. Task 6.2 adds the Kaprog queue, the Kepala
// Sekolah signing screens, and the internal signature routes.
Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('laporan', ReportPageController::class)
        ->name('report.index');
});

Route::middleware(['auth', 'active_role', 'can:report.upload'])->group(function (): void {
    Route::post('laporan', [StudentReportController::class, 'store'])
        ->name('report.store');
    Route::post('laporan/revisi', [StudentReportController::class, 'revise'])
        ->name('report.revise');
});

// M6.2 — internal 5-TTD chain: step 1 (Guru Pembimbing), step 2 (Kaprog), step
// 5 (Kepala Sekolah). The route permission proves the role may sign; the report
// is narrowed by `VisibleTo` in the controller (404 when out of scope).
Route::middleware(['auth', 'active_role', 'can:report.approve.step1'])->group(function (): void {
    Route::patch('laporan/{report}/langkah-1/setujui', [TeacherReportApprovalController::class, 'approve'])
        ->name('report.step1.approve');
    Route::patch('laporan/{report}/langkah-1/tolak', [TeacherReportApprovalController::class, 'reject'])
        ->name('report.step1.reject');
});

Route::middleware(['auth', 'active_role', 'can:report.approve.step2'])->group(function (): void {
    Route::post('laporan/ttd-2/massal', [KaprogReportQueueController::class, 'bulk'])
        ->name('report.step2.bulk');
    Route::patch('laporan/{report}/langkah-2/setujui', [KaprogReportQueueController::class, 'approve'])
        ->name('report.step2.approve');
    Route::patch('laporan/{report}/langkah-2/tolak', [KaprogReportQueueController::class, 'reject'])
        ->name('report.step2.reject');
});

Route::middleware(['auth', 'active_role', 'can:report.approve.step5'])->group(function (): void {
    Route::get('ttd', [PrincipalSignatureController::class, 'index'])
        ->name('signature.index');
    Route::get('riwayat', [PrincipalSignatureController::class, 'riwayat'])
        ->name('signature.history');
    Route::post('laporan/ttd-5/massal', [PrincipalSignatureController::class, 'bulk'])
        ->name('report.step5.bulk');
    Route::patch('laporan/{report}/langkah-5/setujui', [PrincipalSignatureController::class, 'approve'])
        ->name('report.step5.approve');
    Route::patch('laporan/{report}/langkah-5/tolak', [PrincipalSignatureController::class, 'reject'])
        ->name('report.step5.reject');
});

Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('laporan/{report}/lembar-pengesahan', ApprovalSheetController::class)
        ->name('report.approval-sheet');
});

// M6.3 — Hubin Tindak Lanjut: the external-link tab (issue/revoke with a
// recorded reason). Other screens reuse the same IssueLink/RevokeLink actions.
Route::middleware(['auth', 'active_role', 'can:link.reissue'])->group(function (): void {
    Route::get('tindak-lanjut', [TindakLanjutController::class, 'index'])
        ->name('tindak-lanjut.index');
    Route::post('tindak-lanjut/link/{person}', [ExternalLinkController::class, 'issue'])
        ->name('external-links.issue');
    Route::post('tindak-lanjut/link/{link}/cabut', [ExternalLinkController::class, 'revoke'])
        ->name('external-links.revoke');
    Route::post('tindak-lanjut/laporan/{report}/kirim-ulang', [TindakLanjutController::class, 'resend'])
        ->name('report.external.resend');
});

// M6.4 — Hubin fallback: mark an external step valid with wet-signature proof.
Route::middleware(['auth', 'active_role', 'can:fallback.sign'])->group(function (): void {
    Route::post('tindak-lanjut/laporan/{report}/fallback', [FallbackController::class, 'store'])
        ->name('report.fallback');
});

// M8.4 — Hubin Laporan: synchronous accreditation export and the read-only
// audit log. Both are Hubin-only through the permission map.
Route::middleware(['auth', 'active_role', 'can:export.run'])->group(function (): void {
    Route::get('laporan/ekspor', [HubinReportController::class, 'export'])
        ->name('export.accreditation');
});

Route::middleware(['auth', 'active_role', 'can:audit.view'])->group(function (): void {
    Route::get('laporan/audit', [HubinReportController::class, 'audit'])
        ->name('audit.index');
});

// M7.1 — assessment forms. `/penilaian` is shared: Kaprog opens the editor,
// Guru opens the industry screen from 7.3. Writes are scoped to the Kaprog's
// majors inside SaveForm/DuplicateForm.
Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('penilaian', AssessmentPageController::class)
        ->name('assessment.index');
});

Route::middleware(['auth', 'active_role', 'can:form.manage'])->group(function (): void {
    Route::post('penilaian/formulir', [AssessmentFormController::class, 'store'])
        ->name('assessment.forms.store');
    Route::get('penilaian/formulir/{form}', [AssessmentFormController::class, 'edit'])
        ->name('assessment.forms.edit');
    Route::get('penilaian/formulir/{form}/pratinjau', [AssessmentFormController::class, 'preview'])
        ->name('assessment.forms.preview');
    Route::put('penilaian/formulir/{form}', [AssessmentFormController::class, 'update'])
        ->name('assessment.forms.update');
    Route::delete('penilaian/formulir/{form}', [AssessmentFormController::class, 'destroy'])
        ->name('assessment.forms.destroy');
    Route::post('penilaian/formulir/{form}/duplikat', [AssessmentFormController::class, 'duplicate'])
        ->name('assessment.forms.duplicate');
});

// M7.2 - grading schemes. Saving keeps the scheme a draft; publishing makes it
// the live scheme for the major + period (one published row per scope).
Route::middleware(['auth', 'active_role', 'can:scheme.manage'])->group(function (): void {
    Route::post('penilaian/skema', [AssessmentSchemeController::class, 'store'])
        ->name('assessment.schemes.store');
    Route::put('penilaian/skema/{scheme}', [AssessmentSchemeController::class, 'update'])
        ->name('assessment.schemes.update');
    Route::post('penilaian/skema/{scheme}/terbitkan', [AssessmentSchemeController::class, 'publish'])
        ->name('assessment.schemes.publish');
    Route::post('penilaian/skema/{scheme}/duplikat', [AssessmentSchemeController::class, 'duplicate'])
        ->name('assessment.schemes.duplicate');
});

// M7.3 - industry assessment links. A supervising teacher (or Kaprog) issues
// the group's one link; the action re-checks the window and scope (BR-41/42).
Route::middleware(['auth', 'active_role', 'can:industry_assessment.link'])->group(function (): void {
    Route::post('penilaian/industri/{companyPeriod}/{major}/tautan', [TeacherIndustryAssessmentController::class, 'issue'])
        ->name('industry-assessment.link');
});

// M7.4 - sidang. `/sidang` is shared (Kaprog manages, Siswa views). Scheduling
// and printing are Kaprog-scoped in the controllers (uniform 404).
Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('sidang', DefensePageController::class)
        ->name('defense.index');
});

Route::middleware(['auth', 'active_role', 'can:defense.schedule'])->group(function (): void {
    Route::post('sidang', [KaprogDefenseScheduleController::class, 'store'])
        ->name('defense.store');
    Route::post('sidang/sesi', [KaprogDefenseSessionController::class, 'store'])
        ->name('defense.session.store');
    Route::get('sidang/sesi/{schedule}', [KaprogDefenseSessionController::class, 'show'])
        ->name('defense.session.show');
    Route::patch('sidang/sesi/{schedule}/urutan', [KaprogDefenseSessionController::class, 'reorder'])
        ->name('defense.session.reorder');
    Route::patch('sidang/{schedule}', [KaprogDefenseScheduleController::class, 'update'])
        ->name('defense.update');
    Route::post('sidang/{schedule}/tidak-hadir', [KaprogDefenseScheduleController::class, 'absent'])
        ->name('defense.absent');
    Route::post('sidang/{schedule}/ulang', [KaprogDefenseScheduleController::class, 'retake'])
        ->name('defense.retake');
    Route::get('sidang/{schedule}/daftar-hadir', [KaprogDefenseDocumentController::class, 'attendance'])
        ->name('defense.attendance');
    Route::get('sidang/{schedule}/berita-acara', [KaprogDefenseDocumentController::class, 'minutes'])
        ->name('defense.minutes');
});

// M7.5 - finalisasi, rilis, buka kunci, and the printed assessment form.
Route::middleware(['auth', 'active_role', 'can:grade.finalize'])->group(function (): void {
    Route::post('sidang/nilai/{application}/finalkan', [KaprogGradeController::class, 'finalize'])
        ->name('grades.finalize');
});

Route::middleware(['auth', 'active_role', 'can:grade.release'])->group(function (): void {
    Route::post('sidang/nilai/rilis', [KaprogGradeController::class, 'release'])
        ->name('grades.release');
});

Route::middleware(['auth', 'active_role', 'can:grade.unlock'])->group(function (): void {
    Route::post('sidang/nilai/{submission}/buka-kunci', [KaprogGradeController::class, 'unlock'])
        ->name('grades.unlock');
});

Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('nilai', [StudentGradeController::class, 'index'])
        ->name('grades.index');
});

// M8.3 — Walas monitoring and the shared student detail screen. Access is
// checked with `VisibleTo` inside the controllers (uniform 404 out of scope).
Route::middleware(['auth', 'active_role'])->group(function (): void {
    Route::get('monitoring', [MonitoringController::class, 'index'])
        ->name('monitoring.index');
    Route::get('detail-siswa/{student}', StudentDetailController::class)
        ->name('students.show');
});

Route::middleware(['auth', 'active_role', 'can:assessment_form.print'])->group(function (): void {
    Route::get('formulir-penilaian/{application}/{form}', [AssessmentFormPrintController::class, 'print'])
        ->name('assessment-form.print');
});
