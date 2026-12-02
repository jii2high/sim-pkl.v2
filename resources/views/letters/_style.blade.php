@php
    $serif = fn (string $file): string => str_replace('\\', '/', resource_path('fonts/'.$file));
@endphp
<style>
    @font-face {
        font-family: "Liberation Serif";
        font-style: normal;
        font-weight: normal;
        src: url("{{ $serif('LiberationSerif-Regular.ttf') }}") format("truetype");
    }
    @font-face {
        font-family: "Liberation Serif";
        font-style: normal;
        font-weight: bold;
        src: url("{{ $serif('LiberationSerif-Bold.ttf') }}") format("truetype");
    }
    @font-face {
        font-family: "Liberation Serif";
        font-style: italic;
        font-weight: normal;
        src: url("{{ $serif('LiberationSerif-Italic.ttf') }}") format("truetype");
    }
    @font-face {
        font-family: "Liberation Serif";
        font-style: italic;
        font-weight: bold;
        src: url("{{ $serif('LiberationSerif-BoldItalic.ttf') }}") format("truetype");
    }

    @page {
        margin: 1.2cm 2cm 1.2cm 2.2cm;
    }

    body {
        font-family: "Liberation Serif", serif;
        font-size: 11pt;
        color: #000;
        line-height: 1.3;
        margin: 0;
    }

    table {
        border-collapse: collapse;
        width: 100%;
    }

    .kop-table td {
        vertical-align: middle;
    }

    .kop-logo-cell {
        width: 100pt;
        text-align: center;
    }

    .kop-logo {
        width: 82pt;
    }

    .kop-text {
        text-align: center;
    }

    .kop-line {
        font-size: 11pt;
        line-height: 1.2;
    }

    .kop-school {
        font-size: 15pt;
        font-weight: bold;
        line-height: 1.25;
    }

    .kop-address {
        font-size: 8.5pt;
        line-height: 1.25;
    }

    .kop-rule {
        border-top: 3px solid #000;
        border-bottom: 1px solid #000;
        height: 2px;
        margin: 3pt 0 10pt;
    }

    .meta-table td {
        vertical-align: top;
        padding: 0;
    }

    .meta-table .label {
        width: 62pt;
    }

    .text-right {
        text-align: right;
    }

    .body-text {
        text-align: justify;
        margin: 0 0 8pt;
    }

    .data-table th,
    .data-table td {
        border: 1px solid #000;
        padding: 2pt 4pt;
        font-size: 9pt;
        vertical-align: top;
    }

    .data-table th {
        text-align: center;
        font-weight: bold;
    }

    .center {
        text-align: center;
    }

    .signature-table {
        margin-top: 10pt;
        page-break-inside: avoid;
    }

    .signature-table td {
        vertical-align: top;
    }

    .signature-qr {
        width: 40%;
        text-align: center;
        padding-top: 10pt;
    }

    .signature-qr img {
        width: 70pt;
    }

    .qr-caption,
    .qr-number {
        font-size: 7.5pt;
        line-height: 1.2;
    }

    .signature-block {
        width: 60%;
        text-align: center;
        padding-top: 2pt;
    }

    .signature-scan img {
        height: 55pt;
        margin: 1pt 0;
    }

    .signature-name {
        font-weight: bold;
        text-decoration: underline;
    }

    .signature-nip,
    .signature-rank {
        font-size: 11pt;
    }
</style>