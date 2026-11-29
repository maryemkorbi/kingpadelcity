<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A booking is one occupation of one court over one period of time.
     *
     * There is deliberately ONE table here and not two. A coaching session
     * occupies a court exactly as a client booking does (FR-03-04), so it is a
     * row in this table with coach_id filled in. Two separate tables could not
     * prevent a coach and a client being sold the same court at the same hour,
     * because no single constraint could span both of them.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            // Null for a court booking, filled for a coaching session.
            $table->foreignId('coach_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rate_id')->nullable()->constrained()->nullOnDelete();

            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');

            // held | confirmed | cancelled | no_show | completed | expired
            $table->string('state')->default('held');

            /*
             * rate_applied duplicates an amount that also lives in `rates`, and
             * that is deliberate. When management raises prices, a booking taken
             * before the change must keep the price at which it was sold
             * (FR-08-06). A price read live from `rates` would silently rewrite
             * the history of every past booking, and the revenue report with it.
             */
            $table->decimal('rate_applied', 10, 3);

            $table->timestampTz('held_until')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->boolean('charge_stands')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['court_id', 'starts_at']);
            $table->index(['client_id', 'starts_at']);
            $table->index('state');
        });

        DB::statement("
            ALTER TABLE bookings ADD CONSTRAINT bookings_period_valid
            CHECK (ends_at > starts_at)
        ");

        DB::statement("
            ALTER TABLE bookings ADD CONSTRAINT bookings_state_valid
            CHECK (state IN ('held','confirmed','cancelled','no_show','completed','expired'))
        ");

        /*
         * BR-01 — no two live bookings may overlap on the same court.
         *
         * This is the single most important statement in the project.
         *
         * Enforced only by a check in application code, two simultaneous
         * requests can both read the slot as free before either one writes, and
         * the court is sold twice. The window between the check and the write is
         * small, but it opens precisely at the busiest booking times.
         *
         * An exclusion constraint moves the rule into the database. PostgreSQL
         * refuses the second write itself, so no amount of concurrent traffic
         * and no bug in a controller can produce a double booking. Read the
         * statement as: for any two rows on the same court whose state is live,
         * their time ranges may not overlap.
         *
         * `btree_gist` is required because court_id is compared with = (a btree
         * operator) inside a GiST index that also holds a range.
         *
         * The WHERE clause lists the four states that occupy a court: held,
         * confirmed, completed and no_show. A no-show keeps the court because
         * the slot was sold and is still owed. A cancelled or expired booking
         * stops holding its slot simply because those states are not listed.
         * Booking::LIVE_STATES must name exactly the same four states.
         *
         * The extension is created here, not by hand, so that a fresh database
         * built from these migrations alone carries the rule.
         */
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement("
            ALTER TABLE bookings ADD CONSTRAINT bookings_no_overlap
            EXCLUDE USING gist (
                court_id WITH =,
                tstzrange(starts_at, ends_at) WITH &&
            )
            WHERE (state IN ('held','confirmed','completed','no_show'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
