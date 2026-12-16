<?php

use App\Models\TahfidzPengaturan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahfidz_pengaturans', function (Blueprint $table) {
            $table->json('sesi_absensi_halaqah')->nullable()->after('bulan_kehadiran_aktif');
            $table->boolean('terlambat_dihitung_hadir')->default(true)->after('sesi_absensi_halaqah');
            $table->json('ambang_predikat_kehadiran')->nullable()->after('terlambat_dihitung_hadir');
        });

        DB::table('tahfidz_pengaturans')
            ->whereNull('sesi_absensi_halaqah')
            ->update([
                'sesi_absensi_halaqah' => json_encode(TahfidzPengaturan::defaultSesiAbsensi()),
                'terlambat_dihitung_hadir' => true,
                'ambang_predikat_kehadiran' => json_encode(TahfidzPengaturan::defaultAmbangPredikat()),
            ]);
    }

    public function down(): void
    {
        Schema::table('tahfidz_pengaturans', function (Blueprint $table) {
            $table->dropColumn([
                'sesi_absensi_halaqah',
                'terlambat_dihitung_hadir',
                'ambang_predikat_kehadiran',
            ]);
        });
    }
};
