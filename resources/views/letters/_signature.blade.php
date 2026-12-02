{{--
    Kepala Sekolah block + QR verification (BR-14, BR-19). Expects:
    `$principal` (name, rank_title, nip, signature_data_uri), `$qrDataUri`,
    and `$letterNumber`.
--}}
<table class="signature-table">
    <tr>
        <td class="signature-qr">
            <img src="{{ $qrDataUri }}" alt="">
            <div class="qr-caption">Pindai untuk memverifikasi<br>keaslian dokumen</div>
            <div class="qr-number">{{ $letterNumber }}</div>
        </td>
        <td class="signature-block">
            <div>Kepala SMK Negeri 1 Kota Bekasi</div>
            <div class="signature-scan">
                <img src="{{ $principal['signature_data_uri'] }}" alt="">
            </div>
            <div class="signature-name">{{ $principal['name'] }}</div>
            <div class="signature-rank">{{ $principal['rank_title'] }}</div>
            <div class="signature-nip">NIP. {{ $principal['nip'] }}</div>
        </td>
    </tr>
</table>