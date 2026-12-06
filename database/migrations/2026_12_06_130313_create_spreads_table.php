<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A spread laid now and then, apart from the daily reading: it finds its day by date rather than by a key, so
 * removing a day or its reading never touches it, and none of the daily queries ever see it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spreads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind')->default('celtic_cross');
            $table->date('date');
            $table->dateTime('started_at');
            $table->foreignId('significator_card_id')->constrained('cards')->restrictOnDelete();
            $table->text('question')->nullable();
            $table->text('reflection')->nullable();
            $table->text('interpretation')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'started_at']);
            $table->index(['user_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spreads');
    }
};
