<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_raports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->foreignId('mustawa_id')->constrained('tahfidz_mustawas')->restrictOnDelete();
            $table->foreignId('halaqah_id')->nullable()->constrained('tahfidz_halaqahs')->nullOnDelete();
            $table->foreignId('muhaffizh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('muhaffizh_nama_snapshot', 150)->nullable();
            $table->decimal('total_juz_awal', 4, 1)->nullable();
            $table->decimal('total_juz_akhir', 4, 1)->nullable();
            $table->text('rincian_hafalan_snapshot')->nullable();
            $table->unsignedInteger('total_halaman_ziyadah')->default(0);
            $table->unsignedInteger('total_halaman_dauriyyah')->default(0);
            $table->unsignedInteger('total_halaman_itqoniyyah')->default(0);
            $table->unsignedInteger('frekuensi_setoran')->default(0);
            $table->decimal('rata_rata_tasmi', 5, 2)->nullable();
            $table->decimal('rata_rata_munaqosyah', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('predikat_akhir', 30)->nullable();
            $table->text('catatan_muhaffizh')->nullable();
            $table->boolean('rekomendasi_kenaikan_mustawa')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['semester_id', 'santri_id'], 'tahfidz_raports_sem_santri_unique');
            $table->index(['semester_id', 'mustawa_id', 'status'], 'tahfidz_raports_sem_mustawa_status_idx');
            $table->index(['semester_id', 'halaqah_id'], 'tahfidz_raports_sem_halaqah_idx');
            $table->index(['santri_id', 'status', 'semester_id'], 'tahfidz_raports_santri_status_sem_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_raports');
    }
};
