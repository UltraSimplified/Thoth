<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A spread can be laid without a starting card: one drawn before the member kept a daily record has none, and comes
 * in by restoring a backup. A spread started in the app is still laid on the day's main card.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('spreads', function (Blueprint $table) {
            $table->foreignId('significator_card_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations. This fails while any spread has no starting card.
     */
    public function down(): void
    {
        Schema::table('spreads', function (Blueprint $table) {
            $table->foreignId('significator_card_id')->nullable(false)->change();
        });
    }
};
