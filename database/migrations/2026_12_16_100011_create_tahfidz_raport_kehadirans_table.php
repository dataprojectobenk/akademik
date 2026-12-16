<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_raport_kehadirans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahfidz_raport_id')->constrained('tahfidz_raports')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('predikat', 5)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahfidz_raport_id', 'tahun', 'bulan'], 'tahfidz_rk_raport_thn_bln_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_raport_kehadirans');
    }
};
