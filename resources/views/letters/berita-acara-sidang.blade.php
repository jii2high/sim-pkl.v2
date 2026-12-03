<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Sidang</title>
    @include('letters._style')
</head>
<body>
@include('letters._kop')

<div class="center" style="font-weight:bold; margin-bottom:8pt;">BERITA ACARA SIDANG PRAKTIK KERJA INDUSTRI</div>

<p class="body-text">
    Pada hari {{ $schedule['day'] }}, tanggal {{ $schedule['date'] }}, pukul {{ $schedule['time'] }},
    bertempat di {{ $schedule['room'] }}, telah dilaksanakan sidang Praktik Kerja Industri
    bagi siswa:
</p>

<table class="meta-table" style="margin-bottom:8pt;">
    <tr>
        <td class="label">Nama</td>
        <td>: {{ $student['name'] }}</td>
        <td class="label">Kelas</td>
        <td>: {{ $student['classroom'] }}</td>
    </tr>
    <tr>
        <td class="label">NIS / NISN</td>
        <td>: {{ $student['nis'] }} / {{ $student['nisn'] }}</td>
        <td class="label">Jurusan</td>
        <td>: {{ $major }}</td>
    </tr>
    <tr>
        <td class="label">Perusahaan</td>
        <td colspan="3">: {{ $company }}</td>
    </tr>
</table>

<p class="body-text">
    Sidang dilaksanakan oleh penguji {{ $schedule['examiner'] }} dan telah menguji kompetensi
    siswa sesuai Skema Penilaian jurusan. Berita acara ini dibuat sebagai bukti pelaksanaan
    sidang.
</p>

<table class="signature-table">
    <tr>
        <td class="signature-block">
            Penguji,
            <div style="height:52pt;"></div>
            <span class="signature-name">{{ $schedule['examiner'] }}</span>
        </td>
        <td class="signature-block">
            Ketua Kompetensi Keahlian,
            <div style="height:52pt;"></div>
            <span class="signature-name">{{ $kaprog }}</span>
        </td>
    </tr>
</table>
</body>
</html>
