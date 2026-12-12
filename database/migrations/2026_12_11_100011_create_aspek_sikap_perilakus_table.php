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
        Schema::create('aspek_sikap_perilakus', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', ['sikap', 'perilaku']);
            $table->string('nama', 150);
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aspek_sikap_perilakus');
    }
};
