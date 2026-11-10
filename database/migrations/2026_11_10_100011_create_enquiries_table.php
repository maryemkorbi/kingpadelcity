<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contact_name');
            $table->string('email');
            $table->string('telephone')->nullable();
            $table->string('company')->nullable();
            $table->string('event_type')->nullable();
            $table->unsignedInteger('participants')->nullable();
            $table->date('preferred_date')->nullable();
            $table->text('message')->nullable();
            // nouvelle | contactee | devis_envoye | gagnee | perdue
            $table->string('stage')->default('nouvelle');
            // Which form on the public site it arrived from.
            $table->string('source')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('stage');
        });

        DB::statement("
            ALTER TABLE enquiries ADD CONSTRAINT enquiries_stage_valid
            CHECK (stage IN ('nouvelle','contactee','devis_envoye','gagnee','perdue'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
