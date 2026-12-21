<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_lembagas', function (Blueprint $table) {
            $table->unsignedTinyInteger('jp_per_hari')->default(6)->after('bobot_pas_default');
            $table->unsignedTinyInteger('ambang_jp_tidak_masuk')->default(4)->after('jp_per_hari');
            $table->boolean('kbm_terlambat_dihitung_hadir')->default(true)->after('ambang_jp_tidak_masuk');
        });

        Schema::create('kbm_jurnal_pertemuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('kelas_mata_pelajaran_id')->constrained('kelas_mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('pertemuan_ke')->default(1);
            $table->unsignedTinyInteger('jam_ke_mulai')->default(1);
            $table->unsignedTinyInteger('jam_ke_selesai')->default(1);
            $table->unsignedTinyInteger('jumlah_jp')->default(1);
            $table->string('status_pertemuan', 20)->default('terlaksana');
            $table->text('materi_diajarkan');
            $table->text('rencana_pertemuan_berikutnya')->nullable();
            $table->text('catatan_kbm')->nullable();
            $table->unsignedSmallInteger('total_santri_aktif')->default(0);
            $table->unsignedSmallInteger('jumlah_hadir')->default(0);
            $table->unsignedSmallInteger('jumlah_tidak_hadir')->default(0);
            $table->unsignedSmallInteger('jumlah_terlambat')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['semester_id', 'kelas_id', 'tanggal'], 'kbm_jp_sem_kelas_tgl_idx');
            $table->index(['kelas_mata_pelajaran_id', 'tanggal'], 'kbm_jp_km_tgl_idx');
        });

        Schema::create('kesehatan_perawatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('status_perawatan', 30)->default('dirawat_uks');
            $table->string('keluhan_awal', 255)->nullable();
            $table->text('tindakan_medis')->nullable();
            $table->string('sumber', 30)->default('divisi_kesehatan');
            $table->string('status_verifikasi', 20)->default('approved');
            $table->string('tindak_lanjut_ditolak', 20)->nullable();
            $table->foreignId('kbm_jurnal_pertemuan_id')->nullable()->constrained('kbm_jurnal_pertemuans')->nullOnDelete();
            $table->foreignId('dilaporkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('catatan_verifikasi', 255)->nullable();
            $table->timestamps();

            $table->index(['santri_id', 'status_verifikasi', 'tanggal_mulai', 'tanggal_selesai'], 'kes_perawatan_santri_aktif_idx');
            $table->index(['status_verifikasi', 'tanggal_mulai'], 'kes_perawatan_verif_tgl_idx');
        });

        Schema::create('kbm_absensi_ketidakhadirans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kbm_jurnal_pertemuan_id')->constrained('kbm_jurnal_pertemuans')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('status_verifikasi_kesehatan', 20)->nullable();
            $table->foreignId('kesehatan_perawatan_id')->nullable()->constrained('kesehatan_perawatans')->nullOnDelete();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kbm_jurnal_pertemuan_id', 'santri_id'], 'kbm_ak_pertemuan_santri_unique');
            $table->index(['santri_id', 'status'], 'kbm_ak_santri_status_idx');
            $table->index('status_verifikasi_kesehatan', 'kbm_ak_verif_kes_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kbm_absensi_ketidakhadirans');
        Schema::dropIfExists('kesehatan_perawatans');
        Schema::dropIfExists('kbm_jurnal_pertemuans');

        Schema::table('pengaturan_lembagas', function (Blueprint $table) {
            $table->dropColumn([
                'jp_per_hari',
                'ambang_jp_tidak_masuk',
                'kbm_terlambat_dihitung_hadir',
            ]);
        });
    }
};
