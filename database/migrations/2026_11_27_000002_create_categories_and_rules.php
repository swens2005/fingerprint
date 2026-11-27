<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            // income, transfers, bills, food, debt or extras.
            $table->string('group', 20);
            $table->unsignedInteger('position')->default(0);
            // Things like moving house: real spending, but not every month.
            $table->boolean('is_one_off')->default(false);
            $table->timestamps();
        });

        Schema::create('rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('match_text', 120);
            // Lower comes first, and the first rule that matches wins.
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained()->nullOnDelete();
            // "rule" or "manual"; null while unsorted. A category set by
            // hand is never overwritten by a rule.
            $table->string('category_source', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('rule_id');
            $table->dropColumn('category_source');
        });

        Schema::dropIfExists('rules');
        Schema::dropIfExists('categories');
    }
};
