{{--
    Lembar pengesahan laporan PKL (task 6.2, BR-27, AC-30). Lists the version
    each of the five signers signed; a fallback step is marked "TTD basah oleh
    Hubin". The QR opens the report verification page for the final version.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('letters._style')
</head>
<body>
    @include('letters._kop')

    <div class="center" style="margin-bottom: 10pt;">
        <div style="font-size: 13pt; font-weight: bold; text-decoration: underline;">LEMBAR PENGESAHAN</div>
        <div style="font-size: 11pt;">LAPORAN PRAKTIK KERJA LAPANGAN</div>
    </div>

    <table class="meta-table" style="margin-bottom: 10pt;">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $report->application->student->user->name }}</td>
        </tr>
        <tr>
            <td class="label">NIS</td>
            <td>: {{ $report->application->student->nis }}</td>
        </tr>
        <tr>
            <td class="label">Jurusan</td>
            <td>: {{ $report->application->major->name }}</td>
        </tr>
        <tr>
            <td class="label">Perusahaan</td>
            <td>: {{ $report->application->companyPeriod->company->name }}</td>
        </tr>
    </table>

    <p class="body-text">
        Laporan Praktik Kerja Lapangan ini telah disahkan melalui alur lima tanda
        tangan (5-TTD) pada {{ $report->legit_at?->translatedFormat('d F Y') }}.
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24pt;">No</th>
                <th>Penanda tangan</th>
                <th>Versi</th>
                <th>Tanggal</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($signatures as $signature)
                <tr>
                    <td class="center">{{ $signature['step_no'] }}</td>
                    <td>
                        {{ $signature['label'] }}<br>
                        <strong>{{ $signature['name'] ?? '-' }}</strong>
                    </td>
                    <td class="center">{{ $signature['version_no'] !== null ? 'v'.$signature['version_no'] : '-' }}</td>
                    <td class="center">{{ $signature['signed_at']?->translatedFormat('d F Y') ?? '-' }}</td>
                    <td>
                        @if ($signature['status'] !== 'approved')
                            Belum sah
                        @elseif ($signature['method'] === 'fallback')
                            TTD basah oleh Hubin
                        @else
                            TTD digital
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="signature-table" style="margin-top: 16pt;">
        <tr>
            <td class="signature-qr">
                <img src="{{ $qrDataUri }}" alt="">
                <div class="qr-caption">Pindai untuk memverifikasi<br>versi yang disahkan</div>
                <div class="qr-number" style="word-break: break-all;">{{ $verificationUrl }}</div>
            </td>
            <td class="signature-block">
                <div>Bekasi, {{ $report->legit_at?->translatedFormat('d F Y') }}</div>
                <div>Kepala SMK Negeri 1 Kota Bekasi</div>
                <div class="signature-scan"></div>
                <div class="signature-name">{{ $signatures[4]['name'] ?? '-' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
