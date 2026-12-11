<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * status_progres is the sales outcome kept by the assigned marketing
 * (progres / closing / batal), separate from status_keseriusan, which is the
 * admin validation. tanggal_status records when the outcome last changed and
 * keterangan_status why (e.g. booking or DP paid but cancelled).
 * sumber tells leads from the public form apart from leads the admin typed in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_leads', function (Blueprint $table) {
            $table->string('status_progres', 20)->default('progres')->after('status_keseriusan');
            $table->text('keterangan_status')->nullable()->after('status_progres');
            $table->timestamp('tanggal_status')->nullable()->after('keterangan_status');
            $table->string('sumber', 20)->default('website')->after('pesan');
        });
    }

    public function down(): void
    {
        Schema::table('tb_leads', function (Blueprint $table) {
            $table->dropColumn(['status_progres', 'keterangan_status', 'tanggal_status', 'sumber']);
        });
    }
};
