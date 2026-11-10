<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->time('applies_from');
            $table->time('applies_to');
            // Amounts are in Tunisian dinar, which has three decimal places.
            $table->decimal('standard_amount', 10, 3);
            $table->decimal('member_amount', 10, 3);
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->timestamps();

            $table->index(['valid_from', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
