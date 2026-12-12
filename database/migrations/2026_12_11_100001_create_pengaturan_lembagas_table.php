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
        Schema::create('pengaturan_lembagas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_mahad', 150);
            $table->string('kota', 100);
            $table->text('alamat')->nullable();
            $table->string('logo_path')->nullable();
            $table->foreignId('mudir_aktif_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('bobot_uh_default')->default(40);
            $table->unsignedTinyInteger('bobot_pts_default')->default(30);
            $table->unsignedTinyInteger('bobot_pas_default')->default(30);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_lembagas');
    }
};
