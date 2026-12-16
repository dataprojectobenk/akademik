<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_mustawas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('angka_romawi', 10);
            $table->unsignedTinyInteger('urutan');
            $table->string('nama', 100);
            $table->enum('tipe', ['tahsin', 'tahfizh']);
            $table->unsignedTinyInteger('target_juz_min')->default(0);
            $table->unsignedTinyInteger('target_juz_max')->default(0);
            $table->string('deskripsi', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_mustawas');
    }
};
