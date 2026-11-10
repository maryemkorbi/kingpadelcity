<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 3);
            // especes | carte | virement — payment is taken at reception only.
            $table->string('method');
            $table->timestampTz('paid_at');
            /*
             * FR-06-04: receipt numbers are sequential and never reused.
             * The number comes from a PostgreSQL sequence, not from counting the
             * rows: a count would repeat a number as soon as two receipts were
             * issued at the same moment, or after any row was removed.
             */
            $table->unsignedBigInteger('receipt_number')->nullable()->unique();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('paid_at');
        });

        DB::statement('CREATE SEQUENCE receipt_number_seq START WITH 1 INCREMENT BY 1');
        DB::statement("ALTER TABLE payments ALTER COLUMN receipt_number SET DEFAULT nextval('receipt_number_seq')");
        DB::statement("ALTER SEQUENCE receipt_number_seq OWNED BY payments.receipt_number");
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_positive CHECK (amount >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        DB::statement('DROP SEQUENCE IF EXISTS receipt_number_seq');
    }
};
