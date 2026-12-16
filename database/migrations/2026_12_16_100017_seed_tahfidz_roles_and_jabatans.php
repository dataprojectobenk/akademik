<?php

use Database\Seeders\JabatanRoleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new JabatanRoleSeeder)->run();
    }

    public function down(): void
    {
        // Tidak menghapus role/jabatan agar akun pengguna yang sudah terpasang tetap aman.
    }
};
