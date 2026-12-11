<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE schedules
            MODIFY COLUMN day
            ENUM(
                'Minggu',
                'Senin',
                'Selasa',
                'Rabu',
                'Kamis',
                'Jumat',
                'Sabtu'
            )
            CHARACTER SET utf8mb4
            COLLATE utf8mb4_unicode_ci
            NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cegah rollback jika masih ada jadwal hari Minggu
        if (DB::table('schedules')->where('day', 'Minggu')->exists()) {
            throw new RuntimeException(
                'Rollback dibatalkan. Masih terdapat jadwal hari Minggu.'
            );
        }

        DB::statement("
            ALTER TABLE schedules
            MODIFY COLUMN day
            ENUM(
                'Senin',
                'Selasa',
                'Rabu',
                'Kamis',
                'Jumat',
                'Sabtu'
            )
            CHARACTER SET utf8mb4
            COLLATE utf8mb4_unicode_ci
            NOT NULL
        ");
    }
};