<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing now uploads the buyer's transfer receipt (tanda jadi / booking
 * fee) instead of the KTP; the admin validates the lead once it is in.
 * Existing file paths are kept as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_leads', function (Blueprint $table) {
            $table->renameColumn('file_ktp', 'file_bukti_transfer');
        });
    }

    public function down(): void
    {
        Schema::table('tb_leads', function (Blueprint $table) {
            $table->renameColumn('file_bukti_transfer', 'file_ktp');
        });
    }
};
