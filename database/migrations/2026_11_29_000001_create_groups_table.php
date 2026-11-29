<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 80);
            $table->text('description')->nullable();
            $table->date('event_date');
            $table->unsignedInteger('min_value_cents');
            $table->unsignedInteger('max_value_cents');
            $table->string('status', 20)->default('open');
            $table->timestamp('drawn_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('share_token')->nullable();
            $table->char('share_token_hash', 64)->nullable()->unique();
            $table->boolean('share_link_enabled')->default(true);
            $table->timestamps();

            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
