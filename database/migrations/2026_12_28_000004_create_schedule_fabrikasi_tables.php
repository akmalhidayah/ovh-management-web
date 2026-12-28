<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Rencana Kerja Fabrikasi (Tahap 4).
 *
 * Catatan produksi: tabel `users` lama memakai engine MyISAM, sehingga seluruh
 * kolom referensi pengguna (`created_by`, `updated_by`, `evaluated_by`) disimpan
 * sebagai `unsignedBigInteger` nullable berindeks tanpa foreign key fisik ke `users`.
 * Relasi `schedule_fabrikasi_materials` -> `schedule_fabrikasi_requests` memakai
 * foreign key fisik InnoDB -> InnoDB yang aman di MySQL produksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schedule_fabrikasi_requests')) {
            Schema::create('schedule_fabrikasi_requests', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();

                // Identitas & Lokasi
                $table->unsignedSmallInteger('year')->index();
                $table->string('plant', 100)->index();
                $table->string('plant_section', 60)->nullable();
                $table->string('unit', 160)->index();
                $table->string('work_type', 40)->default('Fabrikasi');
                $table->string('executor', 20)->nullable()->index();

                // Kontak User (PDF hal. 105, 109)
                $table->string('pic_user', 160)->nullable();
                $table->string('pic_phone', 40)->nullable();

                // Material & Spesifikasi
                $table->string('notification', 80)->nullable();
                $table->string('order_no', 80)->nullable();
                $table->string('reservation', 80)->nullable();
                $table->string('material_no', 100)->nullable()->index();
                $table->string('short_text', 255)->nullable();
                $table->text('long_text')->nullable();
                $table->text('scope_of_work')->nullable();
                $table->string('program', 255)->nullable();
                $table->string('equipment_id', 100)->nullable()->index();
                $table->decimal('qty_bom', 14, 2)->nullable();
                $table->string('uom_bom', 40)->nullable();
                $table->string('mrp_type', 40)->nullable();
                $table->string('rif', 40)->nullable();
                $table->string('mat_group', 80)->nullable();
                $table->unsignedInteger('lifetime')->nullable();
                $table->string('usage_plan', 120)->nullable();
                $table->string('po_ref', 100)->nullable();
                $table->date('po_date')->nullable();

                // Kuantitas & Harga
                $table->decimal('qty', 14, 2)->nullable();
                $table->string('uom', 40)->nullable();
                $table->decimal('price', 18, 2)->default(0);
                $table->decimal('total_price', 18, 2)->default(0);

                // Drawing (PDF hal. 105)
                $table->string('drawing_path', 255)->nullable();
                $table->string('drawing_original_name', 255)->nullable();
                $table->string('drawing_status', 30)->default('Belum Diunggah');

                // Evaluasi Tim OVH
                $table->string('stage', 80)->nullable();
                $table->string('bom_status', 10)->default('OK');
                $table->decimal('qty_approved', 14, 2)->nullable();
                $table->decimal('price_approved', 18, 2)->nullable();
                $table->decimal('approved_total_price', 18, 2)->default(0);
                $table->string('status', 20)->default('Pending')->index();
                $table->string('pic', 120)->nullable();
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

                $table->index(['year', 'plant'], 'sf_requests_year_plant_index');
                $table->index(['year', 'status', 'is_draft'], 'sf_requests_year_status_draft_index');
            });
        }

        if (! Schema::hasTable('schedule_fabrikasi_materials')) {
            Schema::create('schedule_fabrikasi_materials', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('fabrikasi_request_id')
                    ->constrained('schedule_fabrikasi_requests')
                    ->cascadeOnDelete();
                $table->string('material_no', 100)->nullable();
                $table->string('description', 255);
                $table->decimal('qty', 14, 2)->default(0);
                $table->string('uom', 40)->nullable();
                $table->decimal('unit_price', 18, 2)->default(0);
                $table->decimal('total_price', 18, 2)->default(0);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['fabrikasi_request_id', 'sort_order'], 'sf_materials_req_sort_index');
            });
        }

        if (! Schema::hasTable('schedule_fabrikasi_budgets')) {
            Schema::create('schedule_fabrikasi_budgets', function (Blueprint $table) {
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

                $table->unique(['year', 'plant', 'unit_normalized'], 'sf_budgets_year_plant_unit_unique');
            });
        }

        if (! Schema::hasTable('schedule_fabrikasi_notes')) {
            Schema::create('schedule_fabrikasi_notes', function (Blueprint $table) {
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

                $table->index(['scope', 'reference_id', 'note_date'], 'sf_notes_scope_ref_date_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_fabrikasi_materials');
        Schema::dropIfExists('schedule_fabrikasi_notes');
        Schema::dropIfExists('schedule_fabrikasi_budgets');
        Schema::dropIfExists('schedule_fabrikasi_requests');
    }
};
