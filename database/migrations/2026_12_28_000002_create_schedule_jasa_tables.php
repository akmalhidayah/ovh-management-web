<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Rencana Kerja Jasa (Tahap 2).
 *
 * Catatan produksi: tabel `users` lama memakai engine MyISAM, sehingga seluruh
 * kolom referensi pengguna (`created_by`, `updated_by`, `evaluated_by`) disimpan
 * sebagai `unsignedBigInteger` nullable berindeks tanpa foreign key fisik ke `users`
 * agar kompatibel di MySQL produksi (menghindari errno 150 pada InnoDB).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schedule_jasa_requests')) {
            Schema::create('schedule_jasa_requests', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();

                // Grup 1: Lokasi & Unit Kerja
                $table->unsignedSmallInteger('year')->index();
                $table->string('plant', 100)->index();
                $table->string('area', 100)->nullable();
                $table->string('functional_location', 160)->nullable();
                $table->string('equipment_name', 255)->nullable();
                $table->string('equipment_id', 100)->nullable()->index();
                $table->string('unit', 160)->index();

                // Grup 2: Order Permintaan
                $table->string('notification', 80)->nullable();
                $table->string('description', 255)->nullable();
                $table->decimal('duration', 14, 2)->nullable();
                $table->string('uom_duration', 40)->nullable();
                $table->decimal('qty', 14, 2)->nullable();
                $table->string('uom_qty', 40)->nullable();
                $table->decimal('price', 18, 2)->default(0);
                $table->decimal('total_price', 18, 2)->default(0);

                // Grup 3: Evaluasi
                $table->decimal('duration_approved', 14, 2)->nullable();
                $table->string('uom_duration_approved', 40)->nullable();
                $table->decimal('qty_approved', 14, 2)->nullable();
                $table->string('uom_qty_approved', 40)->nullable();
                $table->decimal('price_approved', 18, 2)->nullable();
                $table->decimal('evaluated_total_price', 18, 2)->default(0);
                $table->decimal('approved_total_price', 18, 2)->default(0);
                $table->string('status', 20)->default('Pending')->index();
                $table->string('process', 80)->nullable();
                $table->text('detail')->nullable();
                $table->text('evaluation_note')->nullable();

                // Draft & Kesiapan Portal User
                $table->boolean('is_draft')->default(false)->index();
                $table->string('source', 30)->default('admin')->index();
                $table->string('submitted_by_name', 160)->nullable();
                $table->timestamp('evaluated_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->unsignedBigInteger('evaluated_by')->nullable()->index();
                $table->timestamps();

                $table->index(['year', 'plant'], 'sj_requests_year_plant_index');
                $table->index(['year', 'status', 'is_draft'], 'sj_requests_year_status_draft_index');
            });
        }

        if (! Schema::hasTable('schedule_jasa_budgets')) {
            Schema::create('schedule_jasa_budgets', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedSmallInteger('year')->index();
                $table->string('plant', 100);
                $table->string('unit', 160);
                $table->string('unit_normalized', 160);
                $table->decimal('amount', 18, 2);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->unique(['year', 'plant', 'unit_normalized'], 'sj_budgets_year_plant_unit_unique');
            });
        }

        if (! Schema::hasTable('schedule_jasa_notes')) {
            Schema::create('schedule_jasa_notes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('scope', 20); // important | request | budget
                $table->unsignedBigInteger('reference_id')->nullable()->index();
                $table->date('note_date');
                $table->string('status', 30)->default('Pending'); // Pending | In Progress | Selesai | Penting
                $table->string('content', 500);
                $table->boolean('is_draft')->default(false);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->index(['scope', 'reference_id', 'note_date'], 'sj_notes_scope_ref_date_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_jasa_notes');
        Schema::dropIfExists('schedule_jasa_budgets');
        Schema::dropIfExists('schedule_jasa_requests');
    }
};
