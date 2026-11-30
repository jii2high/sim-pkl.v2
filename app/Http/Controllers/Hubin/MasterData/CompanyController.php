<?php

namespace App\Http\Controllers\Hubin\MasterData;

use App\Actions\Company\ImportCompanies;
use App\Actions\Company\MergeCompanies;
use App\Actions\Company\SaveCompany;
use App\Actions\Company\SetCompanyQuota;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\ImportCompanyRequest;
use App\Http\Requests\Company\MergeCompanyRequest;
use App\Http\Requests\Company\SaveCompanyRequest;
use App\Http\Requests\Company\SetQuotaRequest;
use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\User;
use App\Support\CompanyDuplicates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Master Data tab Perusahaan (BR-54, M2.3): save, merge duplicates, import, and
 * set the per-year quota. There is no hard delete; duplicates are merged.
 */
class CompanyController extends Controller
{
    public function store(
        SaveCompanyRequest $request,
        SaveCompany $saveCompany,
        CompanyDuplicates $duplicates,
    ): RedirectResponse {
        $company = $saveCompany->handle($this->payload($request));

        return $this->savedWithDuplicates($company, $duplicates);
    }

    public function update(
        SaveCompanyRequest $request,
        SaveCompany $saveCompany,
        CompanyDuplicates $duplicates,
        Company $company,
    ): RedirectResponse {
        $company = $saveCompany->handle($this->payload($request), $company);

        return $this->savedWithDuplicates($company, $duplicates);
    }

    public function merge(
        MergeCompanyRequest $request,
        MergeCompanies $mergeCompanies,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $source = Company::query()->findOrFail($request->integer('source_company_id'));
        $target = Company::query()->findOrFail($request->integer('target_company_id'));

        $mergeCompanies->handle($source, $target, $actor);

        return $this->saved('Perusahaan digabung. Relasi dan audit sudah dipindahkan.');
    }

    public function import(ImportCompanyRequest $request, ImportCompanies $importCompanies): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => 'Pilih berkas yang akan diimpor.']);
        }

        $importCompanies->handle($file, $actor);

        return $this->saved('Berkas perusahaan diterima. Hasil impor muncul di riwayat impor.');
    }

    public function quota(SetQuotaRequest $request, SetCompanyQuota $setQuota): RedirectResponse
    {
        $company = Company::query()->findOrFail($request->integer('company_id'));
        $year = AcademicYear::query()->findOrFail($request->integer('academic_year_id'));

        $quota = $request->validated('quota_override');
        $setQuota->handle($company, $year, $quota === null ? null : (int) $quota);

        return $this->saved(
            $quota === null
                ? 'Kuota dikembalikan ke default sekolah.'
                : 'Kuota perusahaan diperbarui.',
        );
    }

    /**
     * @return array{
     *     name: string, address: string|null, email: string|null,
     *     website: string|null, phone: string|null, contact_name: string|null,
     *     contact_phone: string|null, notes: string|null, is_active: bool
     * }
     */
    private function payload(SaveCompanyRequest $request): array
    {
        $data = $request->validated();

        return [
            'name' => (string) $data['name'],
            'address' => isset($data['address']) ? (string) $data['address'] : null,
            'email' => isset($data['email']) ? (string) $data['email'] : null,
            'website' => isset($data['website']) ? (string) $data['website'] : null,
            'phone' => isset($data['phone']) ? (string) $data['phone'] : null,
            'contact_name' => isset($data['contact_name']) ? (string) $data['contact_name'] : null,
            'contact_phone' => isset($data['contact_phone']) ? (string) $data['contact_phone'] : null,
            'notes' => isset($data['notes']) ? (string) $data['notes'] : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    private function savedWithDuplicates(Company $company, CompanyDuplicates $duplicates): RedirectResponse
    {
        $similar = $duplicates->similar($company->name, $company->address, $company->id);

        if ($similar === []) {
            return $this->saved('Perusahaan disimpan.');
        }

        $names = implode(', ', array_column($similar, 'name'));

        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => "Perusahaan disimpan. Nama/alamat mirip dengan: {$names}. Periksa kemungkinan duplikat.",
        ]);

        return back();
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
