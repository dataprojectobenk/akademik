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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('niy', 30)->nullable()->unique();
            $table->string('nama_lengkap', 150);
            $table->string('no_hp', 20)->nullable();
            $table->enum('jabatan', ['mudir', 'wali_kelas', 'pengajar', 'musyrif', 'staff_tu'])->default('pengajar');
            $table->enum('role', ['super_admin', 'mudir', 'wali_kelas', 'ustadz', 'musyrif'])->default('ustadz');
            $table->boolean('is_pengajar')->default(true);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
