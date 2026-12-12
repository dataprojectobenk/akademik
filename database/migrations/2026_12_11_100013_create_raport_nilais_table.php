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
        Schema::create('raport_nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raport_id')->constrained('raports')->cascadeOnDelete();
            $table->foreignId('kelas_mata_pelajaran_id')->constrained('kelas_mata_pelajarans')->cascadeOnDelete();
            $table->decimal('nilai_pts', 5, 2)->nullable();
            $table->decimal('uh_1', 5, 2)->nullable();
            $table->decimal('uh_2', 5, 2)->nullable();
            $table->decimal('uh_3', 5, 2)->nullable();
            $table->decimal('uh_4', 5, 2)->nullable();
            $table->decimal('nilai_pas', 5, 2)->nullable();
            $table->decimal('nilai_murni', 5, 2)->nullable();
            $table->decimal('nilai_remedial', 5, 2)->nullable();
            $table->boolean('is_remedial')->default(false);
            $table->decimal('nilai_akademik', 5, 2)->nullable();
            $table->enum('predikat_minat', ['A', 'B', 'C', 'D'])->nullable();
            $table->decimal('kkm_snapshot', 5, 2);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['raport_id', 'kelas_mata_pelajaran_id'], 'raport_nilais_raport_kelas_mapel_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_nilais');
    }
};
