<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_absensi_sesis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('halaqah_id')->constrained('tahfidz_halaqahs')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('waktu_sesi', 30)->default('subuh');
            $table->unsignedSmallInteger('total_santri_aktif')->default(0);
            $table->unsignedSmallInteger('jumlah_tidak_hadir')->default(0);
            $table->unsignedSmallInteger('jumlah_terlambat')->default(0);
            $table->unsignedSmallInteger('jumlah_hadir')->default(0);
            $table->text('catatan_sesi')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['halaqah_id', 'tanggal', 'waktu_sesi'], 'tahfidz_as_halaqah_tgl_sesi_unique');
            $table->index(['semester_id', 'tanggal'], 'tahfidz_as_sem_tgl_idx');
            $table->index('dicatat_oleh', 'tahfidz_as_user_idx');
        });

        Schema::create('tahfidz_absensi_ketidakhadirans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahfidz_absensi_sesi_id')
                ->constrained('tahfidz_absensi_sesis')
                ->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahfidz_absensi_sesi_id', 'santri_id'], 'tahfidz_ak_sesi_santri_unique');
            $table->index(['santri_id', 'status'], 'tahfidz_ak_santri_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_absensi_ketidakhadirans');
        Schema::dropIfExists('tahfidz_absensi_sesis');
    }
};
