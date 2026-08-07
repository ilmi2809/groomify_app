<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['reservations', 'reviews'] as $table) {
            if (Schema::hasColumn($table, 'capster_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('capster_id')->nullable()->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasTable('barbers')) {
            return;
        }

        $capsterIdsByName = DB::table('capsters')->pluck('id', 'name');

        foreach (DB::table('barbers')->select('id', 'name')->get() as $barber) {
            $capsterId = $capsterIdsByName[$barber->name] ?? null;

            if (! $capsterId) {
                continue;
            }

            DB::table('reservations')->where('barber_id', $barber->id)->update(['capster_id' => $capsterId]);
            DB::table('reviews')->where('barber_id', $barber->id)->update(['capster_id' => $capsterId]);
        }
    }

    public function down(): void
    {
        foreach (['reviews', 'reservations'] as $table) {
            if (! Schema::hasColumn($table, 'capster_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('capster_id');
            });
        }
    }
};
