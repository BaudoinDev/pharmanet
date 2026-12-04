<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            foreach (['client_id' => 'client', 'pharmacie_id' => 'pharmacy'] as $key => $name) {
                $table->index([$key, 'deleted_at', 'created_at', 'id'], 'reservations_'.$name.'_recent_idx');
                $table->index([$key, 'deleted_at', 'statut', 'created_at', 'id'], 'reservations_'.$name.'_status_recent_idx');
            }
        });
    }

    public function down(): void
    {
        // InnoDB may replace an implicit FK index with a suitable new composite index.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (['client_id' => 'client', 'pharmacie_id' => 'pharmacy'] as $column => $name) {
                $hasSingleColumnIndex = collect(Schema::getIndexes('reservations'))->contains(fn ($index) => $index['columns'] === [$column]);
                if (! $hasSingleColumnIndex) {
                    Schema::table('reservations', fn (Blueprint $table) => $table->index([$column], 'reservations_'.$name.'_lookup_idx'));
                }
            }
        }
        Schema::table('reservations', function (Blueprint $table) {
            foreach (['client', 'pharmacy'] as $name) {
                $table->dropIndex('reservations_'.$name.'_recent_idx');
                $table->dropIndex('reservations_'.$name.'_status_recent_idx');
            }
        });
    }
};
