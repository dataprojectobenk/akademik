<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahfidz_raport_tahsins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahfidz_raport_id')->unique()->constrained('tahfidz_raports')->cascadeOnDelete();
            $table->decimal('nilai_bacaan_halaman_acak', 5, 2)->nullable();
            $table->decimal('nilai_halaman_talaqqi', 5, 2)->nullable();
            $table->decimal('nilai_lainnya', 5, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->decimal('nilai_rata_rata', 5, 2)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_raport_tahsins');
    }
};
