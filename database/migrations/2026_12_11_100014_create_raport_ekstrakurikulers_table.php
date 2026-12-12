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
        Schema::create('raport_ekstrakurikulers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raport_id')->constrained('raports')->cascadeOnDelete();
            $table->foreignId('ekstrakurikuler_id')->constrained('ekstrakurikulers')->cascadeOnDelete();
            $table->enum('nilai_minat', ['A', 'B', 'C', 'D'])->nullable();
            $table->enum('nilai_kesungguhan', ['A', 'B', 'C', 'D'])->nullable();
            $table->enum('nilai_inovasi', ['A', 'B', 'C', 'D'])->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['raport_id', 'ekstrakurikuler_id'], 'raport_ekskul_raport_ekskul_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_ekstrakurikulers');
    }
};
