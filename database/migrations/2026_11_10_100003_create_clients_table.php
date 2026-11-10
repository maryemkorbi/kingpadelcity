<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('surname');
            $table->string('forename');
            // A walk-in booked at the desk has a telephone but no e-mail (FR-02-15).
            $table->string('email')->nullable();
            $table->string('telephone');
            $table->boolean('is_member')->default(false);
            $table->date('member_until')->nullable();
            $table->text('notes')->nullable();
            // Clients are archived, never deleted: their bookings are history.
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            // FR-04-05: a client is never duplicated on e-mail or telephone.
            $table->unique('email');
            $table->unique('telephone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
