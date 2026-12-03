{{--
    Surat Keterangan PKL (M8.1, BR-78). Expects `$letterNumber`, `$issuedAt`,
    `$application`, `$student`, `$finalScore` (Indonesian formatted), `$isPass`
    (bool|null), `$principal`, and `$qrDataUri`. The grade block is only shown
    when the scheme set a passing threshold; otherwise only the score prints.
--}}
@include('letters._style')
<style>
    .letter-title {
        text-align: center;
        font-size: 14pt;
        font-weight: bold;
        text-decoration: underline;
        letter-spacing: 1pt;
        margin: 0 0 2pt;
    }
    .letter-number {
        text-align: center;
        margin: 0 0 10pt;
    }
    .identity-table td {
        padding: 0 0 2pt;
        vertical-align: top;
    }
    .identity-table .label {
        width: 130pt;
    }
    .grade-table {
        width: 60%;
        margin: 0 auto 8pt;
    }
</style>
<body>
    @include('letters._kop')

    <p class="letter-title">SURAT KETERANGAN PRAKTIK KERJA LAPANGAN</p>
    <p class="letter-number">Nomor: {{ $letterNumber }}</p>

    <p class="body-text">
        Yang bertanda tangan di bawah ini Kepala SMK Negeri 1 Kota Bekasi
        menerangkan bahwa:
    </p>

    <table class="identity-table">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $student->user->name }}</td>
        </tr>
        <tr>
            <td class="label">NIS / NISN</td>
            <td>: {{ $student->nis }} / {{ $student->nisn ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kelas</td>
            <td>: {{ $application->classroom->name }}</td>
        </tr>
        <tr>
            <td class="label">Kompetensi Keahlian</td>
            <td>: {{ $application->major->name }}</td>
        </tr>
        <tr>
            <td class="label">Tempat PKL</td>
            <td>: {{ $application->companyPeriod->company->name }}</td>
        </tr>
        <tr>
            <td class="label">Periode PKL</td>
            <td>:
                @if ($application->start_date && $application->end_date)
                    {{ $application->start_date->translatedFormat('j F Y') }}
                    s.d.
                    {{ $application->end_date->translatedFormat('j F Y') }}
                @else
                    {{ $application->academicYear->name }}
                @endif
            </td>
        </tr>
    </table>

    <p class="body-text">
        telah melaksanakan Praktik Kerja Lapangan pada perusahaan tersebut
        dengan hasil penilaian sebagai berikut:
    </p>

    <table class="data-table grade-table">
        <thead>
            <tr>
                <th>NILAI AKHIR</th>
                @if ($isPass !== null)
                    <th>KETERANGAN</th>
                @endif
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="center">{{ $finalScore }}</td>
                @if ($isPass !== null)
                    <td class="center">
                        {{ $isPass ? 'LULUS' : 'TIDAK LULUS' }}
                    </td>
                @endif
            </tr>
        </tbody>
    </table>

    <p class="body-text">
        Demikian surat keterangan ini dibuat untuk dapat dipergunakan
        sebagaimana mestinya.
    </p>

    @include('letters._signature')
</body>
