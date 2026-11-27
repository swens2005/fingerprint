<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Worked out from the transactions and rebuilt after every import.
        // Only "is_hidden" is the owner's own choice.
        Schema::create('recurring', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            // The name as it is compared: lower case, single spaces.
            $table->string('name_key', 255)->index();
            // The usual amount in signed cents: money out is negative.
            $table->bigInteger('amount_cents');
            // "interval" alone is a reserved word in MariaDB.
            $table->string('interval_kind', 20);
            $table->unsignedInteger('occurrences');
            $table->date('first_seen');
            $table->date('last_seen');
            $table->date('expected_next');
            $table->foreignId('last_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring');
    }
};
