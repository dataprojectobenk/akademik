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
        Schema::create('kelas_santris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->unsignedSmallInteger('no_urut')->nullable();
            $table->enum('status', ['aktif', 'naik_kelas', 'tinggal_kelas', 'lulus', 'mutasi'])->default('aktif');
            $table->timestamps();

            $table->unique(['kelas_id', 'santri_id'], 'kelas_santris_kelas_santri_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas_santris');
    }
};
