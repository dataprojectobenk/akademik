<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'role_id']);
        });

        $roleIdsByKode = DB::table('roles')->pluck('id', 'kode');
        $now = now();
        $rows = [];

        DB::table('users')->select(['id', 'role'])->orderBy('id')->chunk(200, function ($users) use ($roleIdsByKode, $now, &$rows): void {
            foreach ($users as $user) {
                $roleId = $roleIdsByKode->get($user->role);
                if ($roleId !== null) {
                    $rows[] = [
                        'user_id' => $user->id,
                        'role_id' => $roleId,
                        'is_primary' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        });

        if ($rows !== []) {
            DB::table('role_user')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
