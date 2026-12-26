<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesantren_absensi_kegiatans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->string('kategori', 20)->default('shalat');
            $table->string('jam_target', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('pesantren_absensi_sesis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('kegiatan_id')->constrained('pesantren_absensi_kegiatans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('total_santri_aktif')->default(0);
            $table->unsignedSmallInteger('jumlah_hadir')->default(0);
            $table->unsignedSmallInteger('jumlah_tidak_hadir')->default(0);
            $table->unsignedSmallInteger('jumlah_terlambat')->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['semester_id', 'kelas_id', 'kegiatan_id', 'tanggal'], 'pes_abs_sesi_unique');
            $table->index(['semester_id', 'tanggal'], 'pes_abs_sesi_sem_tgl_idx');
        });

        Schema::create('pesantren_absensi_ketidakhadirans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pesantren_absensi_sesi_id');
            $table->foreign('pesantren_absensi_sesi_id', 'pes_abs_kh_sesi_fk')
                ->references('id')
                ->on('pesantren_absensi_sesis')
                ->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('keterangan', 255)->nullable();
            $table->string('sumber_otomatis', 30)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pesantren_absensi_sesi_id', 'santri_id'], 'pes_abs_kh_sesi_santri_unique');
            $table->index(['santri_id', 'status'], 'pes_abs_kh_santri_status_idx');
        });

        $now = now();
        $defaults = [
            ['kode' => 'SUBUH', 'nama' => 'Shalat Subuh Berjamaah', 'kategori' => 'shalat', 'jam_target' => '04:30', 'urutan' => 1],
            ['kode' => 'APEL_PAGI', 'nama' => 'Apel & Kegiatan Pagi', 'kategori' => 'umum', 'jam_target' => '06:45', 'urutan' => 2],
            ['kode' => 'DZUHUR', 'nama' => 'Shalat Dzuhur Berjamaah', 'kategori' => 'shalat', 'jam_target' => '12:00', 'urutan' => 3],
            ['kode' => 'ASHAR', 'nama' => 'Shalat Ashar Berjamaah', 'kategori' => 'shalat', 'jam_target' => '15:15', 'urutan' => 4],
            ['kode' => 'MAGHRIB', 'nama' => 'Shalat Maghrib Berjamaah', 'kategori' => 'shalat', 'jam_target' => '18:00', 'urutan' => 5],
            ['kode' => 'ISYA', 'nama' => 'Shalat Isya Berjamaah', 'kategori' => 'shalat', 'jam_target' => '19:15', 'urutan' => 6],
            ['kode' => 'MALAM', 'nama' => 'Belajar Malam / Musyrif Asrama', 'kategori' => 'asrama', 'jam_target' => '20:00', 'urutan' => 7],
        ];

        foreach ($defaults as $item) {
            DB::table('pesantren_absensi_kegiatans')->updateOrInsert(
                ['kode' => $item['kode']],
                [
                    ...$item,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pesantren_absensi_ketidakhadirans');
        Schema::dropIfExists('pesantren_absensi_sesis');
        Schema::dropIfExists('pesantren_absensi_kegiatans');
    }
};
