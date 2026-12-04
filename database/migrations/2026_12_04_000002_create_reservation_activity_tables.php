<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 20);
            $table->string('kind', 40);
            $table->string('reservation_status', 20);
            $table->dateTime('created_at');
            $table->index(['reservation_id', 'id'], 'reservation_events_history_idx');
        });
        Schema::create('reservation_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->dateTime('created_at');
            $table->unique(['reservation_event_id', 'user_id'], 'reservation_alerts_recipient_unique');
            $table->index(['user_id', 'read_at', 'id'], 'reservation_alerts_inbox_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_alerts');
        Schema::dropIfExists('reservation_events');
    }
};
