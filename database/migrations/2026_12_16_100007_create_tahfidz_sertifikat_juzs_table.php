<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_sertifikat_juzs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahfidz_sertifikat_id')->constrained('tahfidz_sertifikats')->cascadeOnDelete();
            $table->unsignedTinyInteger('juz_ke');
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->decimal('nilai_tasmi', 5, 2)->nullable();
            $table->decimal('nilai_munaqosyah', 5, 2)->nullable();
            $table->foreignId('penguji_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('penguji_nama_snapshot', 150)->nullable();
            $table->date('tanggal_ujian')->nullable();
            $table->timestamps();

            $table->unique(['tahfidz_sertifikat_id', 'juz_ke'], 'tahfidz_sj_sertifikat_juz_unique');
            $table->index('penguji_id', 'tahfidz_sj_penguji_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_sertifikat_juzs');
    }
};
