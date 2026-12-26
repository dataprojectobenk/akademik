<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesantren_pelanggaran_kategoris', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('tingkat', 20)->default('ringan');
            $table->unsignedSmallInteger('poin')->default(5);
            $table->string('tindakan_bawaan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('pesantren_pelanggarans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->foreignId('kategori_id')->nullable()->constrained('pesantren_pelanggaran_kategoris')->nullOnDelete();
            $table->date('tanggal');
            $table->string('tingkat', 20)->default('ringan');
            $table->unsignedSmallInteger('poin')->default(0);
            $table->text('uraian');
            $table->text('tindakan_pembinaan')->nullable();
            $table->string('status', 20)->default('tercatat');
            $table->text('catatan_penyelesaian')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index(['semester_id', 'santri_id'], 'pes_pel_sem_santri_idx');
            $table->index(['semester_id', 'status', 'tanggal'], 'pes_pel_sem_status_tgl_idx');
        });

        Schema::create('pesantren_perizinans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->string('jenis_izin', 30)->default('keluar_pondok');
            $table->string('keperluan', 255);
            $table->string('penjemput', 150)->nullable();
            $table->string('no_hp_penjemput', 30)->nullable();
            $table->date('tanggal_keluar');
            $table->string('jam_keluar', 10)->nullable();
            $table->date('estimasi_kembali');
            $table->string('jam_estimasi_kembali', 10)->nullable();
            $table->string('status', 20)->default('keluar');
            $table->timestamp('tanggal_kembali_aktual')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dicatat_kembali_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['semester_id', 'status', 'estimasi_kembali'], 'pes_izin_sem_status_est_idx');
            $table->index(['santri_id', 'tanggal_keluar'], 'pes_izin_santri_tgl_idx');
        });

        $now = now();
        $defaults = [
            ['kode' => 'TT-01', 'nama' => 'Terlambat shalat berjamaah / kegiatan pondok', 'tingkat' => 'ringan', 'poin' => 5, 'tindakan_bawaan' => 'Teguran lisan & istighfar / piket kebersihan ringan', 'urutan' => 1],
            ['kode' => 'TT-02', 'nama' => 'Tidak melaksanakan piket kebersihan asrama/kelas', 'tingkat' => 'ringan', 'poin' => 5, 'tindakan_bawaan' => 'Mengulang piket area asrama', 'urutan' => 2],
            ['kode' => 'TT-03', 'nama' => 'Berpakaian tidak sesuai ketentuan syar\'i / seragam', 'tingkat' => 'ringan', 'poin' => 5, 'tindakan_bawaan' => 'Pembinaan adab berpakaian & perbaikan saat itu juga', 'urutan' => 3],
            ['kode' => 'TT-04', 'nama' => 'Terlambat kembali ke pondok setelah izin', 'tingkat' => 'sedang', 'poin' => 15, 'tindakan_bawaan' => 'Pembinaan musyrif & penundaan izin keluar berikutnya', 'urutan' => 4],
            ['kode' => 'TT-05', 'nama' => 'Tidak mengikuti KBM atau halaqah tanpa keterangan', 'tingkat' => 'sedang', 'poin' => 15, 'tindakan_bawaan' => 'Pemanggilan wali kelas/musyrif & tugas murojaah', 'urutan' => 5],
            ['kode' => 'TT-06', 'nama' => 'Menggunakan barang milik santri lain tanpa izin (ghosob)', 'tingkat' => 'sedang', 'poin' => 20, 'tindakan_bawaan' => 'Pengembalian barang, permintaan maaf, & surat pernyataan', 'urutan' => 6],
            ['kode' => 'TT-07', 'nama' => 'Keluar area pesantren tanpa izin resmi', 'tingkat' => 'berat', 'poin' => 40, 'tindakan_bawaan' => 'Pemanggilan orang tua/wali & surat peringatan', 'urutan' => 7],
            ['kode' => 'TT-08', 'nama' => 'Membawa atau menyimpan gawai/barang terlarang', 'tingkat' => 'berat', 'poin' => 50, 'tindakan_bawaan' => 'Penyitaan barang oleh musyrif & pemanggilan wali santri', 'urutan' => 8],
            ['kode' => 'TT-09', 'nama' => 'Perkelahian, perundungan, atau tindakan kekerasan', 'tingkat' => 'berat', 'poin' => 60, 'tindakan_bawaan' => 'Sidang kedisiplinan bersama Mudir & wali santri', 'urutan' => 9],
        ];

        foreach ($defaults as $item) {
            DB::table('pesantren_pelanggaran_kategoris')->updateOrInsert(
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
        Schema::dropIfExists('pesantren_perizinans');
        Schema::dropIfExists('pesantren_pelanggarans');
        Schema::dropIfExists('pesantren_pelanggaran_kategoris');
    }
};
