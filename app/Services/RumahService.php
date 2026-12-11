<?php

namespace App\Services;

use App\Enums\RumahStatus;
use App\Models\Blok;
use App\Models\Kavling;
use App\Models\Rumah;
use App\Models\TipeRumah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RumahService
{
    /**
     * Adds one or more houses of a house type to a kavling. The block and
     * the kavling are created on first use, so sending the same kavling
     * again adds more houses to it (numbered 1, 2, 3... per kavling), each
     * with its own unique code.
     *
     * @return Collection<int, Rumah>
     */
    public function tambah(TipeRumah $tipe, ?string $namaBlok, string $nomorKavling, RumahStatus|string $status = RumahStatus::Tersedia, int $jumlah = 1): Collection
    {
        $namaBlok = filled($namaBlok) ? trim($namaBlok) : null;
        $nomorKavling = trim($nomorKavling);

        return DB::transaction(function () use ($tipe, $namaBlok, $nomorKavling, $status, $jumlah) {
            $kavling = $this->kavling($tipe->id_perumahan, $namaBlok, $nomorKavling);
            $houses = collect();

            for ($i = 0; $i < $jumlah; $i++) {
                $houses->push(Rumah::create([
                    'id_kavling' => $kavling->id,
                    'id_tipe' => $tipe->id,
                    'status' => $status,
                ]));
            }

            return $houses;
        });
    }

    /**
     * The kavling identified by project + block + number, created if new.
     */
    public function kavling(int $idPerumahan, ?string $namaBlok, string $nomorKavling): Kavling
    {
        $idBlok = $namaBlok !== null
            ? Blok::createOrFirst(['id_perumahan' => $idPerumahan, 'nama' => $namaBlok])->id
            : null;

        $kavling = Kavling::query()
            ->where('id_perumahan', $idPerumahan)
            ->where('nomor_kavling', $nomorKavling)
            ->when($idBlok === null, fn ($q) => $q->whereNull('id_blok'), fn ($q) => $q->where('id_blok', $idBlok))
            ->lockForUpdate()
            ->first();

        return $kavling ?? Kavling::create([
            'id_perumahan' => $idPerumahan,
            'id_blok' => $idBlok,
            'nomor_kavling' => $nomorKavling,
        ]);
    }
}
