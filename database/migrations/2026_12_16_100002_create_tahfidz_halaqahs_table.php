<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_halaqahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('mustawa_id')->constrained('tahfidz_mustawas')->restrictOnDelete();
            $table->string('nama_halaqah', 100);
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->foreignId('muhaffizh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'nama_halaqah'], 'tahfidz_halaqahs_ta_nama_unique');
            $table->index(['tahun_ajaran_id', 'mustawa_id', 'jenis_kelamin'], 'tahfidz_halaqahs_ta_mustawa_jk_idx');
            $table->index(['muhaffizh_id', 'is_active'], 'tahfidz_halaqahs_muhaffizh_aktif_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_halaqahs');
    }
};
