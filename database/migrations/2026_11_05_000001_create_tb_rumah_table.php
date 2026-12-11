<?php

use App\Support\KodeRumah;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Splits the old tb_kavling (one row per house) into:
 *  - tb_kavling: the plot of land, in a project and optionally in a block (FK id_blok)
 *  - tb_rumah:   every house on a kavling, with its own unique kode_rumah,
 *                house type, status and buyer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_rumah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kavling')->constrained('tb_kavling')->cascadeOnDelete();
            $table->foreignId('id_tipe')->constrained('tb_tipe_rumah')->cascadeOnDelete();
            $table->foreignId('id_leads')->nullable()->constrained('tb_leads')->nullOnDelete();
            $table->string('kode_rumah', 30)->unique();
            $table->unsignedSmallInteger('nomor_rumah');
            $table->string('status', 20)->default('tersedia');
            $table->timestamps();

            $table->unique(['id_kavling', 'nomor_rumah']);
        });

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->foreignId('id_perumahan')->nullable()->after('id')->constrained('tb_perumahan')->cascadeOnDelete();
            $table->foreignId('id_blok')->nullable()->after('id_perumahan')->constrained('tb_blok')->nullOnDelete();
        });

        $this->moveHousesToTbRumah();

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->dropForeign(['id_tipe']);
            $table->dropForeign(['id_leads']);
        });

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->dropColumn(['id_tipe', 'blok', 'nomor_rumah', 'status', 'id_leads']);
        });

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->unsignedBigInteger('id_perumahan')->nullable(false)->change();
        });

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->unique(['id_perumahan', 'id_blok', 'nomor_kavling']);
        });
    }

    /**
     * Old rows with the same project, block and kavling number become one
     * kavling holding several houses; every old row becomes a house.
     */
    private function moveHousesToTbRumah(): void
    {
        $rows = DB::table('tb_kavling')
            ->join('tb_tipe_rumah', 'tb_tipe_rumah.id', '=', 'tb_kavling.id_tipe')
            ->join('tb_perumahan', 'tb_perumahan.id', '=', 'tb_tipe_rumah.id_perumahan')
            ->select('tb_kavling.*', 'tb_tipe_rumah.id_perumahan', 'tb_perumahan.nama_perumahan')
            ->orderBy('tb_kavling.id')
            ->get();

        $groups = $rows->groupBy(fn ($row) => $row->id_perumahan.'|'.($row->blok ?? '').'|'.$row->nomor_kavling);

        foreach ($groups as $houses) {
            $first = $houses->first();
            $idBlok = null;

            if (filled($first->blok)) {
                $idBlok = DB::table('tb_blok')->where('id_perumahan', $first->id_perumahan)->where('nama', $first->blok)->value('id')
                    ?? DB::table('tb_blok')->insertGetId([
                        'id_perumahan' => $first->id_perumahan,
                        'nama' => $first->blok,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            DB::table('tb_kavling')->where('id', $first->id)->update([
                'id_perumahan' => $first->id_perumahan,
                'id_blok' => $idBlok,
            ]);

            $nomor = 0;

            foreach ($houses->sortBy(fn ($row) => [(int) $row->nomor_rumah, $row->id]) as $house) {
                $nomor++;

                DB::table('tb_rumah')->insert([
                    'id_kavling' => $first->id,
                    'id_tipe' => $house->id_tipe,
                    'id_leads' => $house->status === 'tersedia' ? null : $house->id_leads,
                    'kode_rumah' => KodeRumah::generate($first->nama_perumahan, $first->id_perumahan, $first->nomor_kavling, $first->id, $nomor),
                    'nomor_rumah' => $nomor,
                    'status' => $house->status,
                    'created_at' => $house->created_at,
                    'updated_at' => $house->updated_at,
                ]);
            }

            DB::table('tb_kavling')->whereIn('id', $houses->pluck('id')->reject(fn ($id) => $id === $first->id))->delete();
        }
    }

    public function down(): void
    {
        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->dropUnique(['id_perumahan', 'id_blok', 'nomor_kavling']);
            $table->foreignId('id_tipe')->nullable()->after('id')->constrained('tb_tipe_rumah')->cascadeOnDelete();
            $table->string('blok', 50)->nullable()->after('id_tipe');
            $table->string('nomor_rumah', 20)->nullable()->after('nomor_kavling');
            $table->string('status', 20)->default('tersedia')->after('nomor_rumah');
            $table->foreignId('id_leads')->nullable()->after('status')->constrained('tb_leads')->nullOnDelete();
        });

        $kavlings = DB::table('tb_kavling')->leftJoin('tb_blok', 'tb_blok.id', '=', 'tb_kavling.id_blok')
            ->select('tb_kavling.*', 'tb_blok.nama as nama_blok')->get()->keyBy('id');

        foreach (DB::table('tb_rumah')->orderBy('id')->get()->groupBy('id_kavling') as $idKavling => $houses) {
            $kavling = $kavlings[$idKavling];
            $multi = $houses->count() > 1;

            foreach ($houses->values() as $i => $house) {
                $values = [
                    'id_tipe' => $house->id_tipe,
                    'blok' => $kavling->nama_blok,
                    'nomor_kavling' => $kavling->nomor_kavling,
                    'nomor_rumah' => $multi ? (string) $house->nomor_rumah : null,
                    'status' => $house->status,
                    'id_leads' => $house->id_leads,
                ];

                if ($i === 0) {
                    DB::table('tb_kavling')->where('id', $idKavling)->update($values);
                } else {
                    DB::table('tb_kavling')->insert($values + ['id_perumahan' => $kavling->id_perumahan, 'created_at' => $house->created_at, 'updated_at' => $house->updated_at]);
                }
            }
        }

        DB::table('tb_kavling')->whereNull('id_tipe')->delete();

        Schema::dropIfExists('tb_rumah');

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->dropForeign(['id_perumahan']);
            $table->dropForeign(['id_blok']);
        });

        Schema::table('tb_kavling', function (Blueprint $table) {
            $table->dropColumn(['id_perumahan', 'id_blok']);
        });
    }
};
