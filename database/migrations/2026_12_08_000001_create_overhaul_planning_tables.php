<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Rencana Overhaul & Pengadaan (tab Overhaul, Barang, Jasa, Kalender).
 *
 * Catatan produksi: tabel `users` lama memakai engine MyISAM (lihat migrasi WOMS),
 * sehingga kolom referensi pengguna (`created_by`, `updated_by`, `user_id`) disimpan
 * sebagai `unsignedBigInteger` berindeks tanpa FK fisik ke `users` agar tidak gagal
 * dengan MySQL errno 150 pada engine InnoDB.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan tabel parsial kosong bila percobaan migrasi sebelumnya gagal di tengah jalan.
        if (
            Schema::hasTable('overhaul_schedule_revisions')
            && ! Schema::hasTable('overhaul_schedule_items')
            && DB::table('overhaul_schedule_revisions')->count() === 0
        ) {
            Schema::drop('overhaul_schedule_revisions');
        }

        if (! Schema::hasTable('overhaul_schedule_revisions')) {
            Schema::create('overhaul_schedule_revisions', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('kind', 20); // overhaul | barang | jasa
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('revision_no');
                // Penanda versi untuk mencegah dua pengguna saling menimpa (optimistic locking).
                $table->unsignedInteger('lock_version')->default(0);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->unique(['kind', 'year', 'revision_no'], 'overhaul_schedule_revisions_unique');
            });
        }

        if (! Schema::hasTable('overhaul_schedule_items')) {
            Schema::create('overhaul_schedule_items', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('revision_id')->constrained('overhaul_schedule_revisions')->cascadeOnDelete();
                $table->unsignedSmallInteger('position')->default(0);
                $table->string('plant', 160)->nullable();
                $table->string('area', 160)->nullable();
                $table->string('name', 160)->nullable();
                $table->string('pic', 60)->nullable();
                $table->date('plan_start')->nullable();
                $table->date('plan_end')->nullable();
                // Estimasi hari tanpa tanggal (dipakai tab Kalender untuk tahun lampau/mendatang).
                $table->decimal('plan_days', 6, 2)->nullable();
                $table->date('actual_start')->nullable();
                $table->date('actual_end')->nullable();
                $table->decimal('actual_days', 6, 2)->nullable();
                $table->timestamps();

                $table->index(['revision_id', 'position'], 'overhaul_schedule_items_revision_position_index');
            });
        }

        if (! Schema::hasTable('overhaul_notes')) {
            Schema::create('overhaul_notes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('context', 20); // overhaul | barang | jasa
                $table->date('note_date');
                $table->string('body', 500);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['context', 'note_date'], 'overhaul_notes_context_date_index');
            });
        }

        if (! Schema::hasTable('overhaul_work_programs')) {
            Schema::create('overhaul_work_programs', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('plant', 160);
                $table->string('area', 160);
                $table->string('description', 500);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['plant', 'area'], 'overhaul_work_programs_plant_area_index');
            });
        }

        if (! Schema::hasTable('overhaul_planning_activities')) {
            Schema::create('overhaul_planning_activities', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('action', 40);
                $table->string('subject_type', 40);
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->json('properties')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['subject_type', 'subject_id'], 'overhaul_planning_activities_subject_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('overhaul_planning_activities');
        Schema::dropIfExists('overhaul_work_programs');
        Schema::dropIfExists('overhaul_notes');
        Schema::dropIfExists('overhaul_schedule_items');
        Schema::dropIfExists('overhaul_schedule_revisions');
    }
};
