<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir Sidang</title>
    @include('letters._style')
</head>
<body>
@include('letters._kop')

<div class="center" style="font-weight:bold; margin-bottom:8pt;">DAFTAR HADIR SIDANG PRAKTIK KERJA INDUSTRI</div>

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
        <td class="label">No. Absen</td>
        <td>: {{ $student['attendance_no'] }}</td>
    </tr>
    <tr>
        <td class="label">Jurusan</td>
        <td>: {{ $major }}</td>
        <td class="label">Perusahaan</td>
        <td>: {{ $company }}</td>
    </tr>
</table>

<table class="meta-table" style="margin-bottom:8pt;">
    <tr>
        <td class="label">Hari, Tanggal</td>
        <td>: {{ $schedule['day'] }}, {{ $schedule['date'] }}</td>
    </tr>
    <tr>
        <td class="label">Waktu</td>
        <td>: {{ $schedule['time'] }}</td>
    </tr>
    <tr>
        <td class="label">Ruang</td>
        <td>: {{ $schedule['room'] }}</td>
    </tr>
    <tr>
        <td class="label">Penguji</td>
        <td>: {{ $schedule['examiner'] }}</td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th style="width:28pt;">No</th>
            <th>Nama</th>
            <th style="width:70pt;">Peran</th>
            <th style="width:120pt;">Tanda Tangan</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="center">1</td>
            <td>{{ $student['name'] }}</td>
            <td>Siswa</td>
            <td style="height:40pt;"></td>
        </tr>
        <tr>
            <td class="center">2</td>
            <td>{{ $schedule['examiner'] }}</td>
            <td>Penguji</td>
            <td style="height:40pt;"></td>
        </tr>
    </tbody>
</table>

<div style="margin-top:14pt; text-align:right;">
    Bekasi, {{ $schedule['date'] }}<br>
    Penguji,
    <div style="height:52pt;"></div>
    <span class="signature-name">{{ $schedule['examiner'] }}</span>
</div>
</body>
</html>
