<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahfidz_raport_kehadirans', function (Blueprint $table) {
            $table->unsignedSmallInteger('total_sesi')->nullable()->after('tahun');
            $table->unsignedSmallInteger('jumlah_hadir')->nullable()->after('total_sesi');
            $table->unsignedSmallInteger('jumlah_sakit')->nullable()->after('jumlah_hadir');
            $table->unsignedSmallInteger('jumlah_izin')->nullable()->after('jumlah_sakit');
            $table->unsignedSmallInteger('jumlah_alpa')->nullable()->after('jumlah_izin');
            $table->unsignedSmallInteger('jumlah_terlambat')->nullable()->after('jumlah_alpa');
            $table->string('sumber_data', 20)->default('manual')->after('jumlah_terlambat');
        });
    }

    public function down(): void
    {
        Schema::table('tahfidz_raport_kehadirans', function (Blueprint $table) {
            $table->dropColumn([
                'total_sesi',
                'jumlah_hadir',
                'jumlah_sakit',
                'jumlah_izin',
                'jumlah_alpa',
                'jumlah_terlambat',
                'sumber_data',
            ]);
        });
    }
};
