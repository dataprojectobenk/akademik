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
        Schema::create('kelas_mata_pelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('guru_pengampu_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('kkm', 5, 2);
            $table->unsignedTinyInteger('bobot_uh')->default(40);
            $table->unsignedTinyInteger('bobot_pts')->default(30);
            $table->unsignedTinyInteger('bobot_pas')->default(30);
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->enum('status_input', ['belum_mulai', 'proses', 'selesai', 'terkunci'])->default('belum_mulai');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kelas_id', 'semester_id', 'mata_pelajaran_id'], 'kelas_mapel_kelas_semester_mapel_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas_mata_pelajarans');
    }
};
