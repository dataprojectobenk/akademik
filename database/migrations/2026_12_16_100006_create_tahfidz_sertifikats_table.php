<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_sertifikats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->foreignId('mustawa_id')->constrained('tahfidz_mustawas')->restrictOnDelete();
            $table->string('jenis_ujian', 10);
            $table->string('paket_juz', 50);
            $table->decimal('rata_rata_tasmi', 5, 2)->nullable();
            $table->decimal('rata_rata_munaqosyah', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('no_sertifikat', 100)->nullable();
            $table->string('no_bulan_keluar', 50)->nullable();
            $table->date('tanggal_sertifikat')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['santri_id', 'jenis_ujian'], 'tahfidz_sert_santri_jenis_idx');
            $table->index(['semester_id', 'jenis_ujian', 'status'], 'tahfidz_sert_sem_jns_status_idx');
            $table->index('no_sertifikat', 'tahfidz_sert_no_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_sertifikats');
    }
};
