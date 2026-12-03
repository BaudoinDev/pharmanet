<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 20)->default('actif')->index();
        });
        Schema::table('reservations', function (Blueprint $table) {
            $table->uuid('paiement_reference')->nullable()->unique();
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('created_by_pharmacie_id')->nullable()->constrained('pharmacies')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['created_by_pharmacie_id']);
            $table->dropColumn('created_by_pharmacie_id');
        });
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique(['paiement_reference']);
            $table->dropColumn('paiement_reference');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
