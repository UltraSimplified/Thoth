<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The first step of making Thoth multi-member: the columns that say who owns each personal record, the
 * per-member card table and the administrator flag. Everything is nullable here; the next migration
 * assigns the existing data to its owner and the one after that makes ownership required.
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
        $this->ensureExistingDataHasOneOwner();

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        foreach (self::PERSONAL_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
        }

        Schema::table('themes', function (Blueprint $table) {
            $table->string('name_hash', 64)->nullable()->after('name');
        });

        Schema::create('user_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->text('personal_note')->nullable();
            $table->string('scan_token')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'card_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_cards');

        Schema::table('themes', function (Blueprint $table) {
            $table->dropColumn('name_hash');
        });

        foreach (array_reverse(self::PERSONAL_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }

    /**
     * Existing personal data can only be given to an owner when there is exactly one account. Checked before
     * anything changes, so a refused upgrade leaves the database as it was. A stored scan always raised its
     * card's image_version, so scan files left on disk by an earlier, wiped database don't count.
     *
     * @throws RuntimeException when there is personal data and no account, or more than one
     */
    private function ensureExistingDataHasOneOwner(): void
    {
        $hasPersonalData = DB::table('days')->exists()
            || DB::table('themes')->exists()
            || DB::table('settings')->exists()
            || DB::table('cards')->whereNotNull('personal_note')->exists()
            || DB::table('cards')->where('image_version', '>', 0)->exists();

        if (! $hasPersonalData) {
            return;
        }

        $accounts = DB::table('users')->count();

        if ($accounts !== 1) {
            throw new RuntimeException(
                "There are readings, settings, card notes or scans, and {$accounts} accounts. "
                .'The upgrade gives the existing data to the one account that owns it, so there must be exactly one. '
                .'Nothing has been changed.'
            );
        }
    }
};
