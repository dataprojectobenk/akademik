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
        Schema::create('raports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->unsignedTinyInteger('sakit')->default(0);
            $table->unsignedTinyInteger('izin')->default(0);
            $table->unsignedTinyInteger('tanpa_keterangan')->default(0);
            $table->text('catatan_asatidz')->nullable();
            $table->text('tanggapan_orang_tua')->nullable();
            $table->decimal('jumlah_nilai', 8, 2)->nullable();
            $table->decimal('rata_rata_nilai', 5, 2)->nullable();
            $table->unsignedSmallInteger('peringkat')->nullable();
            $table->enum('status', ['draft', 'final', 'published'])->default('draft');
            $table->string('wali_kelas_nama_snapshot', 150)->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['semester_id', 'santri_id'], 'raports_semester_santri_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raports');
    }
};
