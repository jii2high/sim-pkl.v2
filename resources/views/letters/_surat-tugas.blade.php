{{--
    Surat Tugas (Milestone §1.4, task 5.2/5.4). Shared by the supervisor and
    visitation letters; the caller passes the `$purpose` sentence and `$company`.
    Expects `$letterNumber`, `$issuedAt` (Carbon), `$company`, `$members`
    (applications), `$teacher` (name, nip, rank_title), `$principal`, and
    `$qrDataUri`. The table always shows ten rows; empty rows stay visible.
--}}
@include('letters._style')
<style>
    .doc-title {
        text-align: center;
        font-size: 14pt;
        font-weight: bold;
        text-decoration: underline;
        margin: 4pt 0 2pt;
    }

    .doc-number {
        text-align: center;
        margin: 0 0 12pt;
    }

    .identity-table {
        width: auto;
        margin: 0 0 10pt 18pt;
    }

    .identity-table .label {
        width: 120pt;
    }
</style>
<body>
    @include('letters._kop')

    <div class="doc-title">SURAT TUGAS</div>
    <div class="doc-number">Nomor: {{ $letterNumber }}</div>

    <p class="body-text">
        Kepala Sekolah Menengah Kejuruan (SMK) Negeri 1 Kota Bekasi menugaskan kepada :
    </p>

    <table class="identity-table">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $teacher['name'] }}</td>
        </tr>
        @if (filled($teacher['nip'] ?? null))
            <tr>
                <td class="label">NIP/NIGB</td>
                <td>: {{ $teacher['nip'] }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Pangkat/Golongan</td>
            <td>: {{ $teacher['rank_title'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td>: Guru</td>
        </tr>
    </table>

    <p class="body-text">{{ $purpose }}</p>

    <p>
        <strong>{{ $company->name }}</strong>
        @if (filled($company->address))
            <br>{{ $company->address }}
        @endif
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%">No</th>
                <th>Nama Siswa Peserta Prakerin</th>
                <th style="width: 28%">Alamat</th>
                <th style="width: 16%">Kelas</th>
                <th style="width: 18%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @for ($row = 0; $row < 10; $row++)
                @php($member = $members[$row] ?? null)
                @php($student = $member?->student)
                <tr class="member-row">
                    <td class="center">{{ $row + 1 }}</td>
                    <td>{{ $student?->user->name }}</td>
                    <td>{{ $student?->address }}</td>
                    <td>{{ $member?->classroom->name }}</td>
                    <td>{{ $student?->nis }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <p class="body-text">
        Demikian agar dilaksanakan dengan penuh tanggung jawab.
    </p>

    <p class="text-right">Bekasi, {{ $issuedAt->translatedFormat('j F Y') }}</p>

    @include('letters._signature')
</body>