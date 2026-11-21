<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The last step of making Thoth multi-member: every personal row must now have an owner, uniqueness is per
 * member (two members can each have a day on the same date, or the same tag), the note columns are wide
 * enough for their encrypted text, and the shared cards table loses the fields that now live in user_cards.
 */
return new class extends Migration
{
    /**
     * The tables whose rows belong to one member.
     *
     * @var list<string>
     */
    private const PERSONAL_TABLES = ['days', 'readings', 'reading_cards', 'themes', 'settings'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::PERSONAL_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
            });
        }

        Schema::table('days', function (Blueprint $table) {
            $table->dropUnique(['date']);
            $table->unique(['user_id', 'date']);
            $table->text('event_note')->nullable()->change();
            $table->text('outcome_note')->nullable()->change();
        });

        Schema::table('themes', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->unique(['user_id', 'name_hash']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->unique(['user_id', 'key']);
        });

        Schema::table('readings', function (Blueprint $table) {
            $table->index(['user_id', 'card_id']);
        });

        Schema::table('reading_cards', function (Blueprint $table) {
            $table->index(['user_id', 'card_id']);
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn(['personal_note', 'image_version']);
        });
    }

    /**
     * Reverse the migrations. The card notes and scan versions themselves are not copied back; rolling back
     * the upgrade means restoring the copy of the database taken before it.
     */
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->text('personal_note')->nullable();
            $table->unsignedInteger('image_version')->default(0);
        });

        Schema::table('reading_cards', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'card_id']);
        });

        Schema::table('readings', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'card_id']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'key']);
            $table->unique(['key']);
        });

        Schema::table('themes', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'name_hash']);
            $table->unique(['name']);
        });

        Schema::table('days', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date']);
            $table->unique(['date']);
            $table->string('event_note', 255)->nullable()->change();
            $table->string('outcome_note', 255)->nullable()->change();
        });

        foreach (array_reverse(self::PERSONAL_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        }
    }
};
