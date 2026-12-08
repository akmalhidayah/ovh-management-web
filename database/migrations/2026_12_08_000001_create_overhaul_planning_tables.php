<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Rencana Overhaul & Pengadaan (tab Overhaul, Barang, Jasa, Kalender).
 * Sebelumnya data hanya tersimpan di localStorage browser.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overhaul_schedule_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20); // overhaul | barang | jasa
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('revision_no');
            // Penanda versi untuk mencegah dua pengguna saling menimpa (optimistic locking).
            $table->unsignedInteger('lock_version')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kind', 'year', 'revision_no'], 'overhaul_schedule_revisions_unique');
        });

        Schema::create('overhaul_schedule_items', function (Blueprint $table) {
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

        Schema::create('overhaul_notes', function (Blueprint $table) {
            $table->id();
            $table->string('context', 20); // overhaul | barang | jasa
            $table->date('note_date');
            $table->string('body', 500);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['context', 'note_date'], 'overhaul_notes_context_date_index');
        });

        Schema::create('overhaul_work_programs', function (Blueprint $table) {
            $table->id();
            $table->string('plant', 160);
            $table->string('area', 160);
            $table->string('description', 500);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['plant', 'area'], 'overhaul_work_programs_plant_area_index');
        });

        Schema::create('overhaul_planning_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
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

    public function down(): void
    {
        Schema::dropIfExists('overhaul_planning_activities');
        Schema::dropIfExists('overhaul_work_programs');
        Schema::dropIfExists('overhaul_notes');
        Schema::dropIfExists('overhaul_schedule_items');
        Schema::dropIfExists('overhaul_schedule_revisions');
    }
};
