<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sarpras_lokasis', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 120);
            $table->string('kategori', 30)->default('umum');
            $table->foreignId('kelas_id')->nullable()->constrained('kelas', 'id', 'srp_loc_kelas_fk')->nullOnDelete();
            $table->foreignId('penanggung_jawab_id')->nullable()->constrained('users', 'id', 'srp_loc_pj_fk')->nullOnDelete();
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['kategori', 'is_active'], 'srp_loc_kat_act_idx');
        });

        Schema::create('sarpras_inventaris', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lokasi_id')->constrained('sarpras_lokasis', 'id', 'srp_inv_loc_fk')->cascadeOnDelete();
            $table->string('kode_inventaris', 40)->unique();
            $table->string('nama_barang', 150);
            $table->string('kategori_barang', 30)->default('lainnya');
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('satuan', 30)->default('unit');
            $table->string('kondisi', 30)->default('baik');
            $table->string('catatan', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['lokasi_id', 'kondisi', 'is_active'], 'srp_inv_loc_cond_idx');
        });

        Schema::create('sarpras_laporans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_tiket', 30)->unique();
            $table->foreignId('semester_id')->constrained('semesters', 'id', 'srp_lap_sem_fk')->cascadeOnDelete();
            $table->foreignId('lokasi_id')->constrained('sarpras_lokasis', 'id', 'srp_lap_loc_fk')->cascadeOnDelete();
            $table->foreignId('inventaris_id')->nullable()->constrained('sarpras_inventaris', 'id', 'srp_lap_inv_fk')->nullOnDelete();
            $table->foreignId('pelapor_id')->nullable()->constrained('users', 'id', 'srp_lap_pelapor_fk')->nullOnDelete();
            $table->string('urgensi', 20)->default('sedang');
            $table->string('judul', 180);
            $table->text('uraian');
            $table->unsignedSmallInteger('jumlah_terdampak')->default(1);
            $table->string('status', 30)->default('dilaporkan');
            $table->foreignId('petugas_id')->nullable()->constrained('users', 'id', 'srp_lap_petugas_fk')->nullOnDelete();
            $table->text('tindakan_perbaikan')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->date('tanggal_lapor');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->index(['semester_id', 'status', 'urgensi'], 'srp_lap_sem_stat_urg_idx');
            $table->index(['lokasi_id', 'status'], 'srp_lap_loc_stat_idx');
        });

        Schema::create('sarpras_peminjamans', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_peminjaman', 30)->unique();
            $table->foreignId('semester_id')->constrained('semesters', 'id', 'srp_pjm_sem_fk')->cascadeOnDelete();
            $table->foreignId('lokasi_id')->nullable()->constrained('sarpras_lokasis', 'id', 'srp_pjm_loc_fk')->nullOnDelete();
            $table->foreignId('inventaris_id')->nullable()->constrained('sarpras_inventaris', 'id', 'srp_pjm_inv_fk')->nullOnDelete();
            $table->foreignId('pemohon_id')->nullable()->constrained('users', 'id', 'srp_pjm_pemohon_fk')->nullOnDelete();
            $table->string('jenis', 30)->default('peminjaman_aset');
            $table->string('nama_kebutuhan', 180);
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('keperluan', 255);
            $table->date('tanggal_pakai');
            $table->date('tanggal_kembali_rencana')->nullable();
            $table->date('tanggal_kembali_aktual')->nullable();
            $table->string('status', 30)->default('menunggu');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users', 'id', 'srp_pjm_acc_fk')->nullOnDelete();
            $table->text('catatan_petugas')->nullable();
            $table->timestamps();

            $table->index(['semester_id', 'status', 'tanggal_pakai'], 'srp_pjm_sem_stat_tgl_idx');
            $table->index(['pemohon_id', 'status'], 'srp_pjm_pemohon_stat_idx');
        });

        $now = now();
        $defaultLokasis = [
            ['kode' => 'MSJ-01', 'nama' => "Masjid Utama Ma'had", 'kategori' => 'masjid', 'keterangan' => 'Area shalat berjamaah, kajian & kegiatan tahfidz'],
            ['kode' => 'KTR-01', 'nama' => 'Kantor Tata Usaha & Asatidz', 'kategori' => 'kantor_lab', 'keterangan' => 'Ruang administrasi akademik dan ruang guru'],
            ['kode' => 'UKS-01', 'nama' => 'Unit Kesehatan Santri (UKS)', 'kategori' => 'kantor_lab', 'keterangan' => 'Ruang perawatan kesehatan santri'],
            ['kode' => 'ASR-PA', 'nama' => 'Komplek Asrama Banin (Ikhwan)', 'kategori' => 'asrama', 'keterangan' => 'Area kamar santri ikhwan'],
            ['kode' => 'ASR-PI', 'nama' => 'Komplek Asrama Banat (Akhwat)', 'kategori' => 'asrama', 'keterangan' => 'Area kamar santri akhwat'],
            ['kode' => 'UMM-01', 'nama' => 'Lapangan & Area Umum Pondok', 'kategori' => 'umum', 'keterangan' => 'Halaman, sanitasi umum, dan fasilitas luar ruang'],
        ];

        foreach ($defaultLokasis as $loc) {
            DB::table('sarpras_lokasis')->updateOrInsert(
                ['kode' => $loc['kode']],
                [
                    ...$loc,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        if (Schema::hasTable('jabatans')) {
            foreach (PermissionCatalog::defaultJabatans() as $jabatan) {
                if ($jabatan['kode'] === 'sarpras') {
                    DB::table('jabatans')->updateOrInsert(
                        ['kode' => 'sarpras'],
                        [
                            'nama' => $jabatan['nama'],
                            'deskripsi' => $jabatan['deskripsi'],
                            'is_system' => true,
                            'is_active' => true,
                            'urutan' => $jabatan['urutan'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }

        if (Schema::hasTable('roles')) {
            foreach (PermissionCatalog::defaultRoles() as $role) {
                if ($role['kode'] === 'sarpras') {
                    DB::table('roles')->updateOrInsert(
                        ['kode' => 'sarpras'],
                        [
                            'nama' => $role['nama'],
                            'deskripsi' => $role['deskripsi'],
                            'permissions' => json_encode($role['permissions']),
                            'is_system' => true,
                            'is_active' => true,
                            'urutan' => $role['urutan'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }

            $superAdminRole = DB::table('roles')->where('kode', 'super_admin')->first();
            if ($superAdminRole) {
                $perms = json_decode((string) ($superAdminRole->permissions ?? '[]'), true);
                if (! is_array($perms)) {
                    $perms = [];
                }
                if (! in_array('pesantren.sarpras.manage', $perms, true)) {
                    $perms[] = 'pesantren.sarpras.manage';
                    DB::table('roles')->where('id', $superAdminRole->id)->update([
                        'permissions' => json_encode(array_values(array_unique($perms))),
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sarpras_peminjamans');
        Schema::dropIfExists('sarpras_laporans');
        Schema::dropIfExists('sarpras_inventaris');
        Schema::dropIfExists('sarpras_lokasis');
    }
};
