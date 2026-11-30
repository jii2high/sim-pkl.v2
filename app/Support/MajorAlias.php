<?php

namespace App\Support;

/**
 * The eight official majors (docs/Milestone.md §1.1) and the aliases the school
 * uses in imports (BR-99). Only the official name is stored; an alias is an
 * input convenience and never reaches the database.
 */
final class MajorAlias
{
    /**
     * Official code => official name, exactly as it appears on school letters.
     *
     * @var array<string, string>
     */
    public const OFFICIAL = [
        'TJKT' => 'Teknik Jaringan Komputer dan Telekomunikasi',
        'PPLG' => 'Pengembangan Perangkat Lunak dan GIM',
        'DKV' => 'Desain Komunikasi Visual',
        'AKL' => 'Akuntansi dan Keuangan Lembaga',
        'DPB' => 'Desain dan Produksi Busana',
        'TKR' => 'Teknik Otomotif',
        'TP' => 'Teknik Mesin',
        'TPFL' => 'Teknik Pengelasan dan Fabrikasi Logam',
    ];

    /**
     * Extra spellings accepted on an import row, keyed by official code.
     *
     * @var array<string, list<string>>
     */
    private const ALIASES = [
        'TJKT' => ['tkj', 'teknik komputer dan jaringan', 'teknik komputer dan jaringan (tkj)'],
        'PPLG' => ['rpl', 'rekayasa perangkat lunak', 'rekayasa perangkat lunak (rpl)', 'pengembangan perangkat lunak dan gim'],
        'DKV' => ['multimedia'],
        'AKL' => ['akuntansi', 'akuntansi dan keuangan lembaga (akl)'],
        'DPB' => ['busana', 'busana butik', 'busana/dpb', 'desain dan produksi busana', 'desain & produksi busana'],
        'TKR' => ['teknik kendaraan ringan', 'teknik kendaraan ringan (tkr)', 'teknik otomotif (tkr)'],
        'TP' => ['teknik permesinan', 'teknik permesinan (tp)', 'teknik mesin (tp)'],
        'TPFL' => ['teknik pengelasan', 'teknik pengelasan dan fabrikasi logam'],
    ];

    /**
     * Resolve an alias, official name, or code to its official code.
     */
    public static function normalize(string $value): ?string
    {
        $key = self::key($value);

        if ($key === '') {
            return null;
        }

        foreach (self::OFFICIAL as $code => $name) {
            if ($key === self::key($code) || $key === self::key($name)) {
                return $code;
            }

            foreach (self::ALIASES[$code] as $alias) {
                if ($key === self::key($alias)) {
                    return $code;
                }
            }
        }

        return null;
    }

    public static function officialName(string $code): ?string
    {
        return self::OFFICIAL[$code] ?? null;
    }

    /**
     * Trim, lowercase, and collapse whitespace so "Busana  Butik" matches
     * "busana butik".
     */
    public static function key(string $value): string
    {
        return (string) preg_replace('/\s+/u', ' ', mb_strtolower(trim($value)));
    }
}
