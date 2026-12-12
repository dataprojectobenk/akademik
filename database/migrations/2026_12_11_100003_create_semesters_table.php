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
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->enum('nama', ['Ganjil', 'Genap']);
            $table->unsignedTinyInteger('kode_angka');
            $table->date('titimangsa_raport')->nullable();
            $table->string('kota_titimangsa', 100)->default('Purwakarta');
            $table->string('mudir_nama_snapshot', 150)->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'kode_angka'], 'semesters_tahun_kode_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
