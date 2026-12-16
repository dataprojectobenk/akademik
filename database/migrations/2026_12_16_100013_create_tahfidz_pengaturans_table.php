<?php

use Database\Seeders\TahfidzPengaturanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_pengaturans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('koordinator_tahfidz_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('kkm_tahsin_default', 5, 2)->default(70.00);
            $table->decimal('kkm_tahfizh_default', 5, 2)->default(70.00);
            $table->string('tahsin_mode_hitung', 20)->default('rata_rata');
            $table->unsignedTinyInteger('tahsin_bobot_acak')->default(34);
            $table->unsignedTinyInteger('tahsin_bobot_talaqqi')->default(33);
            $table->unsignedTinyInteger('tahsin_bobot_lainnya')->default(33);
            $table->unsignedTinyInteger('tahfizh_bobot_tasmi')->default(50);
            $table->unsignedTinyInteger('tahfizh_bobot_munaqosyah')->default(50);
            $table->string('pembulatan_nilai', 20)->default('round_integer');
            $table->string('mode_periode_kehadiran', 20)->default('semester');
            $table->json('bulan_kehadiran_aktif')->nullable();
            $table->boolean('sertakan_kelas_13_dan_khatam')->default(true);
            $table->string('judul_raport_tahsin', 150)->default('LAPORAN HASIL BELAJAR TAHSIN AL-QURAN');
            $table->string('judul_raport_tahfidz', 150)->default('LAPORAN HASIL BELAJAR TAHFIDZ AL-QURAN');
            $table->boolean('tampilkan_rekap_setoran')->default(true);
            $table->boolean('tampilkan_riwayat_sertifikat')->default(true);
            $table->boolean('tampilkan_kehadiran_halaqah')->default(true);
            $table->boolean('tampilkan_ttd_mudir')->default(true);
            $table->boolean('tampilkan_ttd_koordinator')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('tahfidz_mustawas', function (Blueprint $table) {
            $table->decimal('kkm_default', 5, 2)->default(70.00)->after('tipe');
        });

        Schema::table('santris', function (Blueprint $table) {
            $table->string('jenjang_aktif', 20)->nullable()->change();
        });

        (new TahfidzPengaturanSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('tahfidz_mustawas', function (Blueprint $table) {
            $table->dropColumn('kkm_default');
        });

        Schema::dropIfExists('tahfidz_pengaturans');
    }
};
