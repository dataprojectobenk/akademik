<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_profils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->unique()->constrained('santris')->cascadeOnDelete();
            $table->foreignId('mustawa_aktif_id')->nullable()->constrained('tahfidz_mustawas')->nullOnDelete();
            $table->foreignId('muhaffizh_aktif_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total_hafalan_juz', 4, 1)->default(0.0);
            $table->text('rincian_hafalan')->nullable();
            $table->unsignedTinyInteger('juz_saat_ini')->nullable();
            $table->unsignedSmallInteger('halaman_saat_ini')->nullable();
            $table->boolean('is_khatam')->default(false);
            $table->text('catatan_umum')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('mustawa_aktif_id', 'tahfidz_profils_mustawa_idx');
            $table->index('muhaffizh_aktif_id', 'tahfidz_profils_muhaffizh_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_profils');
    }
};
