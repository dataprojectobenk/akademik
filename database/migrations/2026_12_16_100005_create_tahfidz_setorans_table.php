<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_setorans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('halaqah_id')->nullable()->constrained('tahfidz_halaqahs')->nullOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->foreignId('muhaffizh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_setor');
            $table->string('jenis_setoran', 20);
            $table->unsignedTinyInteger('juz_mulai')->nullable();
            $table->unsignedTinyInteger('juz_sampai')->nullable();
            $table->string('juz', 30)->nullable();
            $table->unsignedSmallInteger('halaman_mulai')->nullable();
            $table->unsignedSmallInteger('halaman_sampai')->nullable();
            $table->string('no_halaman', 50)->nullable();
            $table->unsignedSmallInteger('jumlah_halaman')->default(1);
            $table->string('predikat', 25)->nullable();
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->text('catatan_kendala')->nullable();
            $table->foreignId('input_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['halaqah_id', 'tanggal_setor'], 'tahfidz_setorans_halaqah_tgl_idx');
            $table->index(['semester_id', 'santri_id', 'tanggal_setor'], 'tahfidz_setorans_sem_santri_tgl_idx');
            $table->index(['semester_id', 'santri_id', 'jenis_setoran'], 'tahfidz_setorans_sem_santri_jns_idx');
            $table->index(['semester_id', 'jenis_setoran'], 'tahfidz_setorans_sem_jns_idx');
            $table->index(['santri_id', 'juz_mulai', 'juz_sampai'], 'tahfidz_setorans_santri_juz_rng_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_setorans');
    }
};
