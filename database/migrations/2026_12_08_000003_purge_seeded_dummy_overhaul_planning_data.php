<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menghapus khusus data dummy Rencana Overhaul & Pengadaan yang sebelumnya
     * dibuat oleh seeder (ditandai created_by IS NULL & updated_by IS NULL).
     * Data asli buatan pengguna (created_by terisi) dan tabel modul lain tidak disentuh.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            if (Schema::hasTable('overhaul_schedule_revisions')) {
                DB::table('overhaul_schedule_revisions')
                    ->whereNull('created_by')
                    ->whereNull('updated_by')
                    ->where('lock_version', 0)
                    ->delete();
            }

            if (Schema::hasTable('overhaul_notes')) {
                DB::table('overhaul_notes')
                    ->whereNull('created_by')
                    ->whereNull('updated_by')
                    ->delete();
            }

            if (Schema::hasTable('overhaul_work_programs')) {
                DB::table('overhaul_work_programs')
                    ->whereNull('created_by')
                    ->whereNull('updated_by')
                    ->delete();
            }
        });
    }

    public function down(): void
    {
        // Pembersihan data dummy satu arah; tidak mengembalikan data contoh ke produksi.
    }
};
