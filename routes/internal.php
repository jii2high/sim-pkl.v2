<?php

use App\Http\Controllers\Hubin\AcademicYear\AcademicYearController;
use App\Http\Controllers\Hubin\AcademicYear\ImportController;
use App\Http\Controllers\Hubin\Account\AccountController;
use App\Http\Controllers\Hubin\Account\StaffAccountController;
use App\Http\Controllers\Hubin\Account\StudentAccountController;
use App\Http\Controllers\Hubin\FaqController as HubinFaqController;
use App\Http\Controllers\Hubin\MasterData\AcademicController;
use App\Http\Controllers\Hubin\MasterData\CompanyController;
use App\Http\Controllers\Hubin\MasterData\ExaminerController;
use App\Http\Controllers\Hubin\MasterData\SignerController;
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
