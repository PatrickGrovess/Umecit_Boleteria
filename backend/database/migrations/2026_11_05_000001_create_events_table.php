<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->longText('description')->nullable();
            $table->enum('category', ['sports', 'academic', 'cultural', 'other'])->default('other');
            $table->string('location', 255);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('booking_closes_at')->nullable();
            $table->unsignedInteger('capacity');
            $table->decimal('ticket_price', 10, 2)->default(0);
            $table->enum('status', ['draft', 'published', 'cancelled', 'completed'])->default('draft');
            $table->string('image_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'starts_at']);
            $table->index(['category', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
