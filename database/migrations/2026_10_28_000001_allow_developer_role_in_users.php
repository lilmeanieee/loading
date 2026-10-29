<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM `users` LIKE 'role'");

        if (str_starts_with(strtolower((string) ($column->Type ?? '')), 'enum(')) {
            DB::statement('ALTER TABLE `users` MODIFY `role` VARCHAR(50) NOT NULL');
        }
    }

    public function down(): void
    {
        //
    }
};