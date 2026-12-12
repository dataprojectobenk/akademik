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
        Schema::create('santri_orang_tuas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->unique()->constrained('santris')->cascadeOnDelete();
            $table->string('nama_ayah', 150)->nullable();
            $table->string('profesi_ayah', 100)->nullable();
            $table->text('alamat_ayah')->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->string('profesi_ibu', 100)->nullable();
            $table->text('alamat_ibu')->nullable();
            $table->string('nama_wali', 150)->nullable();
            $table->string('profesi_wali', 100)->nullable();
            $table->text('alamat_wali')->nullable();
            $table->string('no_hp_orang_tua', 20)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('santri_orang_tuas');
    }
};
