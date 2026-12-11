<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Builds the unique code of a house (tb_rumah.kode_rumah), e.g. "ARM-A01-1":
 * project initials, kavling number and the house number on that kavling.
 */
class KodeRumah
{
    /**
     * "Arkana Residence Mayangan" -> "ARM", "Scandinavian Hill Phase 2" -> "SHP2".
     */
    public static function prefix(string $namaPerumahan): string
    {
        $initials = collect(preg_split('/\s+/', trim($namaPerumahan)) ?: [])
            ->map(fn (string $word) => preg_replace('/[^A-Za-z0-9]/', '', $word))
            ->filter()
            ->map(fn (string $word) => strtoupper($word[0]))
            ->take(4)
            ->implode('');

        return $initials !== '' ? $initials : 'RMH';
    }

    /**
     * A code no other house uses yet. Two projects can share initials and a
     * project can reuse a kavling number in two blocks, so the project and
     * kavling ids are appended only when the short code is already taken.
     */
    public static function generate(string $namaPerumahan, int $idPerumahan, string $nomorKavling, int $idKavling, int $nomorRumah): string
    {
        $prefix = static::prefix($namaPerumahan);
        $kavling = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $nomorKavling) ?: (string) $idKavling);

        $candidates = [
            "{$prefix}-{$kavling}-{$nomorRumah}",
            "{$prefix}{$idPerumahan}-{$kavling}-{$nomorRumah}",
            "{$prefix}{$idPerumahan}-K{$idKavling}-{$nomorRumah}",
        ];

        foreach ($candidates as $kode) {
            if (! DB::table('tb_rumah')->where('kode_rumah', $kode)->exists()) {
                return $kode;
            }
        }

        return end($candidates);
    }
}
