<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('court_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['court_id', 'starts_at']);
        });

        // A block cannot end before it starts.
        DB::statement('ALTER TABLE court_blocks ADD CONSTRAINT court_blocks_period_valid CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('court_blocks');
    }
};
