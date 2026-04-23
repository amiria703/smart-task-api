<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->text('description')->nullable();

            /*
             * Enum stored as string — avoids a separate lookup table for a small,
             * well-known, rarely-changing set of values.
             * The Model constants (Task::STATUSES, Task::PRIORITIES) are the single
             * source of truth used by both this migration and Form Requests.
             */
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])
                  ->default('pending');
            $table->enum('priority', ['low', 'medium', 'high'])
                  ->default('medium');

            $table->string('category')->nullable();
            $table->json('tags')->nullable();       // Flexible labelling without a pivot table

            $table->timestamp('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
            $table->softDeletes(); // Preserve task history; hard-delete requires explicit action

            // ── Indexes ──────────────────────────────────────────────────────

            // Covers the most common list query: user's tasks filtered by status + priority
            $table->index(['user_id', 'status', 'priority'], 'tasks_user_status_priority_idx');

            // Due date filter and ordering
            $table->index('due_date');

            // Category filter (used in insights breakdown)
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
