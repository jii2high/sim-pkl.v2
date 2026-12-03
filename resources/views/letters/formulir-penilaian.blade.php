<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Formulir Penilaian</title>
    @include('letters._style')
</head>
<body>
@include('letters._kop')

<div class="center" style="font-weight:bold; margin-bottom:6pt;">FORMULIR PENILAIAN PRAKTIK KERJA INDUSTRI</div>
<div class="center" style="margin-bottom:8pt;">{{ $major }}</div>

<table class="meta-table" style="margin-bottom:6pt;">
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
</table>

<div style="font-weight:bold; margin-bottom:3pt;">Tempat Pelaksanaan Prakerin</div>
<table class="meta-table" style="margin-bottom:6pt;">
    <tr>
        <td class="label">Nama Institusi</td>
        <td>: {{ $prakerin['place'] }}</td>
    </tr>
    <tr>
        <td class="label">Waktu</td>
        <td>: {{ $prakerin['start'] }} s.d. {{ $prakerin['end'] }}</td>
    </tr>
    <tr>
        <td class="label">Lama Prakerin</td>
        <td>: {{ $prakerin['duration'] }}</td>
    </tr>
</table>

<table class="meta-table" style="margin-bottom:6pt;">
    <tr>
        <td class="label">Pimpinan Industri</td>
        <td>: {{ $industry_leader }}</td>
        <td class="label">NIK</td>
        <td>: _______________________</td>
    </tr>
    <tr>
        <td class="label">Pembimbing Sekolah</td>
        <td>: {{ $school_supervisor['name'] }}</td>
        <td class="label">NIP</td>
        <td>: {{ $school_supervisor['nip'] ?: '_______________________' }}</td>
    </tr>
</table>

<div style="margin-bottom:3pt;">Pelaksanaan praktik kerja industri meliputi:</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width:22pt;">NO</th>
            <th>{{ $assessor === 'Pembimbing Industri' ? 'Kompetensi atau Capaian' : 'Kompetensi yang Diuji' }}</th>
            @if ($form->uses_time_allocation)
                <th style="width:60pt;">Alokasi Waktu</th>
            @endif
            <th style="width:44pt;">Nilai</th>
            <th style="width:40pt;">KET</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($sections as $index => $section)
            <tr>
                <td class="center">{{ ['I','II','III','IV','V','VI','VII','VIII'][$index] ?? $index + 1 }}</td>
                <td colspan="{{ $form->uses_time_allocation ? 4 : 3 }}" style="font-weight:bold; text-transform:uppercase;">{{ $section['title'] }}</td>
            </tr>
            @if ($section['description'] && count($section['items']) === 0)
                <tr>
                    <td></td>
                    <td colspan="{{ $form->uses_time_allocation ? 4 : 3 }}" style="font-style:italic;">{{ $section['description'] }}</td>
                </tr>
            @endif
            @foreach ($section['items'] as $itemIndex => $item)
                <tr>
                    <td class="center">{{ $itemIndex + 1 }}</td>
                    <td>
                        {{ $item['label'] }}
                        @if ($item['description'])
                            <div style="font-style:italic; font-size:8pt;">{{ $item['description'] }}</div>
                        @endif
                    </td>
                    @if ($form->uses_time_allocation)
                        <td class="center">{{ $item['time_allocation'] }}</td>
                    @endif
                    <td class="center">{{ $item['score'] }}</td>
                    <td></td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>

@if ($form->has_attendance)
    <div style="margin-top:8pt; font-weight:bold;">Kehadiran</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Tanpa Keterangan</th>
                <th>Jumlah</th>
                <th>KET</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="center">{{ $attendance['sick'] }}</td>
                <td class="center">{{ $attendance['permit'] }}</td>
                <td class="center">{{ $attendance['absent'] }}</td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>
@endif

@if ($form->has_notes)
    <div style="margin-top:8pt; font-weight:bold;">Catatan</div>
    <div style="border:1px solid #000; min-height:36pt; padding:4pt;">{{ $notes }}</div>
@endif

<div style="margin-top:16pt; text-align:right;">
    Bekasi, {{ now()->translatedFormat('d F Y') }}<br>
    {{ $assessor }},
    <div style="height:52pt;"></div>
    <span class="signature-name">{{ $assessor === 'Pembimbing Industri' ? $industry_leader : $school_supervisor['name'] }}</span>
</div>
</body>
</html>
