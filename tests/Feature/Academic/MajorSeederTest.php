<?php

use App\Models\Major;
use App\Support\MajorAlias;
use Database\Seeders\Base\MajorSeeder;

it('M2.1-1: seeds the eight official majors once and keeps them on re-run', function () {
    $this->seed(MajorSeeder::class);
    $this->seed(MajorSeeder::class);

    expect(Major::query()->count())->toBe(8);

    $majors = Major::query()->pluck('name', 'code')->all();

    expect($majors)->toMatchArray([
        'TJKT' => 'Teknik Jaringan Komputer dan Telekomunikasi',
        'PPLG' => 'Pengembangan Perangkat Lunak dan GIM',
        'DKV' => 'Desain Komunikasi Visual',
        'AKL' => 'Akuntansi dan Keuangan Lembaga',
        'DPB' => 'Desain dan Produksi Busana',
        'TKR' => 'Teknik Otomotif',
        'TP' => 'Teknik Mesin',
        'TPFL' => 'Teknik Pengelasan dan Fabrikasi Logam',
    ]);

    expect(Major::query()->where('is_active', true)->count())->toBe(8);
})->group('M2.1-1');

it('M2.1-1: resolves the aliases used on import rows to the official code', function (string $input, string $expected) {
    expect(MajorAlias::normalize($input))->toBe($expected);
})->with([
    'TKJ lama' => ['Teknik Komputer dan Jaringan (TKJ)', 'TJKT'],
    'spasi berlebih' => ['  teknik   komputer dan jaringan ', 'TJKT'],
    'RPL lama' => ['Rekayasa Perangkat Lunak (RPL)', 'PPLG'],
    'GIM kecil' => ['Pengembangan Perangkat Lunak dan Gim', 'PPLG'],
    'multimedia' => ['Multimedia', 'DKV'],
    'busana butik' => ['Busana Butik', 'DPB'],
    'busana slash' => ['Busana/DPB', 'DPB'],
    'TKR lama' => ['Teknik Kendaraan Ringan (TKR)', 'TKR'],
    'TP lama' => ['Teknik Permesinan (TP)', 'TP'],
    'pengelasan' => ['Teknik Pengelasan', 'TPFL'],
    'kode resmi' => ['akl', 'AKL'],
    'nama resmi' => ['Teknik Jaringan Komputer dan Telekomunikasi', 'TJKT'],
])->group('M2.1-1');

it('M2.1-1: returns null for a major the school does not have', function () {
    expect(MajorAlias::normalize('Teknik Grafika'))->toBeNull()
        ->and(MajorAlias::normalize('   '))->toBeNull();
})->group('M2.1-1');
