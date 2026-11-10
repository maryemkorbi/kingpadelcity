<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // An account belongs to exactly one person: a client OR a staff member.
            // FR-04-04: a walk-in client created at the desk is linked to an
            // account later, when that person registers with the same telephone.
            $table->foreignId('client_id')->nullable()->after('id')
                  ->constrained()->nullOnDelete();
            $table->foreignId('staff_member_id')->nullable()->after('client_id')
                  ->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropConstrainedForeignId('staff_member_id');
            $table->dropColumn(['failed_attempts', 'locked_until']);
        });
    }
};
