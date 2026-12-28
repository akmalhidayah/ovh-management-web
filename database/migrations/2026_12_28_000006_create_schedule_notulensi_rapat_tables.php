<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel modul Rencana Kerja Notulensi Rapat: Persiapan, Overhaul, & Term of Reference (Tahap 6).
 *
 * Catatan produksi: tabel `users` lama memakai engine MyISAM, sehingga seluruh kolom referensi
 * pengguna (`created_by`, `updated_by`) disimpan sebagai `unsignedBigInteger` nullable berindeks
 * tanpa foreign key fisik ke `users`. Foreign key fisik hanya digunakan antar tabel InnoDB baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schedule_meeting_minutes')) {
            Schema::create('schedule_meeting_minutes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('category', 20)->index(); // persiapan | overhaul
                $table->unsignedSmallInteger('year')->index();
                $table->string('plant', 100)->index();
                $table->date('meeting_date')->index();
                $table->string('time_start', 10)->nullable();
                $table->string('time_label', 80);
                $table->string('title', 255);
                $table->string('description', 255);
                $table->string('location', 255);
                $table->json('agenda_json');
                $table->string('leader', 160);
                $table->string('secretary', 160);
                $table->json('hse_json');
                $table->text('footer_note')->nullable();
                $table->string('sign_city', 100)->default('Pangkep');
                $table->date('sign_date')->nullable();

                // Lampiran privat
                $table->string('foto1_path', 255)->nullable();
                $table->string('foto1_original_name', 255)->nullable();
                $table->string('foto2_path', 255)->nullable();
                $table->string('foto2_original_name', 255)->nullable();
                $table->string('daftar_hadir_path', 255)->nullable();
                $table->string('daftar_hadir_original_name', 255)->nullable();

                $table->boolean('is_draft')->default(false)->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->index(['category', 'year', 'plant'], 'sn_mom_cat_year_plant_index');
                $table->index(['category', 'year', 'meeting_date'], 'sn_mom_cat_year_date_index');
            });
        }

        if (! Schema::hasTable('schedule_meeting_minute_items')) {
            Schema::create('schedule_meeting_minute_items', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('meeting_minute_id')
                    ->constrained('schedule_meeting_minutes')
                    ->cascadeOnDelete();
                $table->text('deskripsi')->nullable();
                $table->text('masalah')->nullable();
                $table->text('tindak_lanjut')->nullable();
                $table->text('note')->nullable();
                $table->text('pic')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['meeting_minute_id', 'sort_order'], 'sn_mom_items_parent_sort_index');
            });
        }

        if (! Schema::hasTable('schedule_meeting_tors')) {
            Schema::create('schedule_meeting_tors', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedSmallInteger('year')->index();
                $table->string('plant', 100)->index();
                $table->string('doc_number', 100)->nullable();
                $table->string('title', 255);
                $table->date('tor_date')->index();

                // Bagian terstruktur TOR (2 halaman PDF)
                $table->longText('background')->nullable();
                $table->longText('objectives')->nullable();
                $table->text('schedule_venue')->nullable();
                $table->text('participants')->nullable();
                $table->longText('discussion_agenda')->nullable();
                $table->json('rundown_json')->nullable();
                $table->longText('expected_output')->nullable();
                $table->text('supporting_docs')->nullable();
                $table->text('closing')->nullable();

                // Penandatanganan (2 kotak tanda tangan)
                $table->string('sign_city', 100)->default('Pangkep');
                $table->date('sign_date')->nullable();
                $table->string('prepared_by_name', 160)->nullable();
                $table->string('prepared_by_title', 160)->nullable();
                $table->string('approved_by_name', 160)->nullable();
                $table->string('approved_by_title', 160)->nullable();

                $table->boolean('is_draft')->default(false)->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->index(['year', 'plant', 'tor_date'], 'sn_tor_year_plant_date_index');
            });
        }

        if (! Schema::hasTable('schedule_meeting_tor_comments')) {
            Schema::create('schedule_meeting_tor_comments', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('tor_id')
                    ->constrained('schedule_meeting_tors')
                    ->cascadeOnDelete();
                $table->date('comment_date');
                $table->string('author_name', 160);
                $table->string('status', 30)->default('Open'); // Open | Ditindaklanjuti | Selesai
                $table->string('content', 1000);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();

                $table->index(['tor_id', 'comment_date'], 'sn_tor_comments_parent_date_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_meeting_tor_comments');
        Schema::dropIfExists('schedule_meeting_minute_items');
        Schema::dropIfExists('schedule_meeting_tors');
        Schema::dropIfExists('schedule_meeting_minutes');
    }
};
