<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi Tahap 7: Portal Pengajuan Rencana Kerja User & Kontrol Buka/Tutup Periode.
 *
 * Catatan produksi: tabel `users` memakai engine MyISAM. Kolom baru pada `users` hanya
 * boolean berindeks, sedangkan tabel baru `schedule_submission_periods` memakai InnoDB
 * dengan `updated_by` bertipe unsignedBigInteger nullable berindeks TANPA foreign key fisik ke `users`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'can_submit_schedule')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('can_submit_schedule')
                    ->default(false)
                    ->after('secondary_role')
                    ->index('users_can_submit_schedule_index');
            });
        }

        if (! Schema::hasTable('schedule_submission_periods')) {
            Schema::create('schedule_submission_periods', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedSmallInteger('year')->index();
                $table->string('module', 30);
                $table->boolean('is_open')->default(false)->index();
                $table->timestamp('opens_at')->nullable();
                $table->timestamp('closes_at')->nullable();
                $table->string('announcement', 500)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->unique(['year', 'module'], 'schedule_submission_periods_year_module_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_submission_periods');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'can_submit_schedule')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex('users_can_submit_schedule_index');
                $table->dropColumn('can_submit_schedule');
            });
        }
    }
};
