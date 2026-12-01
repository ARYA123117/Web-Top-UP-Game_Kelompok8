<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('role', 80)->nullable();
            $table->string('photo_url', 500)->nullable();
            $table->string('badge', 40)->nullable();
            $table->string('id_label', 30)->nullable();
            $table->string('id_value', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 4 kartu awal; nama, peran, dan foto diubah di Admin > Tim.
        $now = now();
        foreach ([
            ['Nama Anggota 1', 'Project Manager'],
            ['Nama Anggota 2', 'Backend Developer'],
            ['Nama Anggota 3', 'Frontend Developer'],
            ['Nama Anggota 4', 'UI/UX Designer'],
        ] as $i => [$name, $role]) {
            DB::table('team_members')->insert([
                'name' => $name, 'role' => $role, 'badge' => 'Tim Suki Cell',
                'id_label' => 'Anggota', 'id_value' => sprintf('SC-%02d', $i + 1),
                'is_active' => true, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
