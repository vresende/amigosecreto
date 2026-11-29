<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table): void {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('giver_participant_id')->constrained('participants')->cascadeOnDelete();
            $table->text('receiver_participant_id');
            $table->string('notification_status', 20)->default('pending');
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('last_requested_at')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'giver_participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
