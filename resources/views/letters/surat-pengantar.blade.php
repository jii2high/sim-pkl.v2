{{--
    Surat pengantar PKL (Milestone §1.4, BR-14). Expects `$letterNumber`,
    `$issuedAt` (Carbon), `$company`, `$members`, `$academicYear`, `$principal`,
    and `$qrDataUri`. The table always shows six rows; empty rows stay visible.
--}}
@include('letters._style')
<body>
    @include('letters._kop')

    <table class="meta-table">
        <tr>
            <td>
                <table>
                    <tr>
                        <td class="label">Nomor</td>
                        <td>: {{ $letterNumber }}</td>
                    </tr>
                    <tr>
                        <td class="label">Lamp</td>
                        <td>: -</td>
                    </tr>
                    <tr>
                        <td class="label">Perihal</td>
                        <td>: Permohonan Praktik Kerja Lapangan (PKL)</td>
                    </tr>
                </table>
            </td>
            <td class="text-right">
                Bekasi, {{ $issuedAt->translatedFormat('j F Y') }}
            </td>
        </tr>
    </table>

    <p>Kepada Yth :</p>
    <p>
        <strong>{{ $company->name }}</strong>
        @if (filled($company->address))
            <br>{{ $company->address }}
        @endif
    </p>

    <p class="body-text">
        Dengan hormat, dalam rangka pelaksanaan Pendidikan Sistem Ganda (PSG) dan
        untuk memberikan pengalaman kerja nyata kepada peserta didik, kami mohon
        kesediaan Bapak/Ibu untuk menerima siswa kami melaksanakan Praktik Kerja
        Lapangan (PKL) di perusahaan yang Bapak/Ibu pimpin.
    </p>

    <p class="body-text">
        Adapun nama siswa yang kami ajukan adalah sebagai berikut:
    </p>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%">NO</th>
                <th>NAMA</th>
                <th style="width: 14%">NIS</th>
                <th>KOMP.KEAHLIAN</th>
                <th style="width: 30%">KET</th>
            </tr>
        </thead>
        <tbody>
            @for ($row = 0; $row < 6; $row++)
                @php($member = $members[$row] ?? null)
                @php($student = $member?->application->student)
                @php($ket = collect([$student?->address, $student?->phone])->filter(fn ($value) => filled($value))->implode(' / '))
                <tr class="member-row">
                    <td class="center">{{ $row + 1 }}</td>
                    <td>{{ $student?->user->name }}</td>
                    <td class="center">{{ $student?->nis }}</td>
                    <td>{{ $member?->application->major->name }}</td>
                    <td>{{ $ket }}</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <p class="body-text">
        Rencana pelaksanaan pada {{ $academicYear->starts_on->translatedFormat('F Y') }}
        s.d {{ $academicYear->ends_on->translatedFormat('F Y') }} dengan menyesuaikan
        program yang ada di perusahaan Bapak/Ibu.
    </p>

    <p class="body-text">
        Demikian surat permohonan ini kami sampaikan. Atas perhatian dan kerja sama
        Bapak/Ibu, kami ucapkan terima kasih.
    </p>

    @include('letters._signature')
</body>