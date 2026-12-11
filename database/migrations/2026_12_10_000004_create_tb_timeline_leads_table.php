<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Progress steps of a lead shown on the consumer portal timeline. A row is
 * written when the assigned marketing marks a step done or not done; steps
 * without a row fall back to the status derived from the lead's data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_timeline_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_leads')->constrained('tb_leads')->cascadeOnDelete();
            $table->foreignId('id_marketing')->nullable()->constrained('tb_akun')->nullOnDelete();
            $table->string('tahap', 30);
            $table->boolean('selesai')->default(false);
            $table->date('tanggal')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['id_leads', 'tahap']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_timeline_leads');
    }
};
