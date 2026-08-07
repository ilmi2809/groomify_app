<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['reservations', 'reviews'] as $table) {
            if (! Schema::hasColumn($table, 'barber_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('barber_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Legacy barber IDs may be absent on records created after the Capster migration.
    }
};
