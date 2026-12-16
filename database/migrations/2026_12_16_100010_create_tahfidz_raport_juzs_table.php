<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_raport_juzs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahfidz_raport_id')->constrained('tahfidz_raports')->cascadeOnDelete();
            $table->unsignedTinyInteger('juz_ke');
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->decimal('nilai_tasmi', 5, 2)->nullable();
            $table->decimal('nilai_munaqosyah', 5, 2)->nullable();
            $table->decimal('nilai_akhir_juz', 5, 2)->nullable();
            $table->foreignId('penguji_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('penguji_nama_snapshot', 150)->nullable();
            $table->date('tanggal_ujian')->nullable();
            $table->boolean('is_remedial')->default(false);
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahfidz_raport_id', 'juz_ke'], 'tahfidz_rj_raport_juz_unique');
            $table->index('penguji_id', 'tahfidz_rj_penguji_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_raport_juzs');
    }
};
