<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('M1.5-1: the application account cannot UPDATE or DELETE audit_logs', function () {
    expect(fn () => DB::connection('restricted')->statement("UPDATE audit_logs SET action = 'ubah'"))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::connection('restricted')->statement('DELETE FROM audit_logs'))
        ->toThrow(QueryException::class);
})->group('M1.5-1');

it('M1.5-1: the application account can INSERT and SELECT audit_logs', function () {
    $id = DB::connection('restricted')->table('audit_logs')->insertGetId([
        'action' => 'privilege.probe',
        'subject_type' => 'probe',
        'created_at' => now(),
    ]);

    expect($id)->toBeGreaterThan(0);

    $row = DB::connection('restricted')->table('audit_logs')->where('id', $id)->first();

    expect($row)->not->toBeNull()
        ->and($row->action)->toBe('privilege.probe');
})->group('M1.5-1');
