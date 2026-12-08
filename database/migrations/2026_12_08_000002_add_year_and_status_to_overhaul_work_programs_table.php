<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Program Kerja sesuai PPT (hal. 29–30): tahun, status (Menunggu/Dikonfirmasi) dan konfirmasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overhaul_work_programs', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->nullable()->after('id');
            $table->string('status', 20)->default('menunggu')->after('description');
            // Referensi logis ke tabel `users` (MyISAM di produksi), tanpa FK fisik agar tidak terkena errno 150.
            $table->unsignedBigInteger('confirmed_by')->nullable()->after('status')->index('overhaul_work_programs_confirmed_by_index');
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');

            $table->index(['year', 'status'], 'overhaul_work_programs_year_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('overhaul_work_programs', function (Blueprint $table) {
            $table->dropIndex('overhaul_work_programs_year_status_index');
            $table->dropIndex('overhaul_work_programs_confirmed_by_index');
            $table->dropColumn(['year', 'status', 'confirmed_by', 'confirmed_at']);
        });
    }
};
