<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('jenjang', ['wustha', 'ulya']);
            $table->unsignedTinyInteger('tingkat_kelas');
            $table->string('nama_kelas', 50);
            $table->foreignId('wali_kelas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('kkm_default', 5, 2)->default(60.00);
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'nama_kelas'], 'kelas_tahun_nama_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
