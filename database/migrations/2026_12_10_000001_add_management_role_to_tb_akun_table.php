<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "management" role: a read-only account for company leadership
 * that can monitor every data set without creating or changing anything.
 * The role column keeps its CHECK constraint with the new value included.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setRoles(['admin', 'marketing', 'leads', 'management']);
    }

    public function down(): void
    {
        DB::table('tb_akun')->where('role', 'management')->delete();

        $this->setRoles(['admin', 'marketing', 'leads']);
    }

    private function setRoles(array $roles): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $allowed = implode(', ', array_map(fn ($role) => "'{$role}'", $roles));

            DB::statement('ALTER TABLE tb_akun DROP CONSTRAINT IF EXISTS tb_akun_role_check');
            DB::statement("ALTER TABLE tb_akun ADD CONSTRAINT tb_akun_role_check CHECK (role IN ({$allowed}))");

            return;
        }

        Schema::table('tb_akun', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->change();
        });
    }
};
