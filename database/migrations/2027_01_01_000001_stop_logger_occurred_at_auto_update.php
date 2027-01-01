<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * MySQL/MariaDB memberi ON UPDATE CURRENT_TIMESTAMP otomatis pada kolom timestamp NOT NULL
 * pertama, sehingga waktu kejadian alarm tertimpa setiap kali log diperbarui.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE logger MODIFY occurred_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
    }

    public function down(): void
    {
        // Sengaja kosong: perilaku lama merusak waktu kejadian
    }
};
