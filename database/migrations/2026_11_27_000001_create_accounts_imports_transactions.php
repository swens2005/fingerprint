<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('kind', 20);
            // Never the number itself: its last digits to show, and a hash
            // to recognize the account in the next file.
            $table->string('masked_number', 40);
            $table->char('number_hash', 64)->unique();
            $table->char('currency', 3);
            $table->timestamps();
        });

        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->char('file_hash', 64)->unique();
            $table->date('first_date');
            $table->date('last_date');
            $table->unsignedInteger('row_count');
            $table->unsignedInteger('new_count');
            $table->unsignedInteger('duplicate_count');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('import_id')->constrained()->cascadeOnDelete();
            $table->date('booked_on')->index();
            $table->date('value_date');
            // Signed cents: money out is negative (ADR 0002).
            $table->bigInteger('amount_cents');
            $table->bigInteger('balance_after_cents');
            $table->string('kind', 80);
            $table->string('counterparty', 255);
            $table->string('memo', 500);
            $table->text('description');
            $table->char('fingerprint', 64);
            $table->timestamps();

            $table->unique(['account_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('imports');
        Schema::dropIfExists('accounts');
    }
};
