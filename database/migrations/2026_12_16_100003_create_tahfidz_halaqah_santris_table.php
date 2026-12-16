<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_halaqah_santris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('halaqah_id')->constrained('tahfidz_halaqahs')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->date('tanggal_gabung')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['halaqah_id', 'santri_id'], 'tahfidz_hs_halaqah_santri_unique');
            $table->index(['santri_id', 'is_active'], 'tahfidz_hs_santri_aktif_idx');
            $table->index(['tahun_ajaran_id', 'santri_id', 'is_active'], 'tahfidz_hs_ta_santri_aktif_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_halaqah_santris');
    }
};
