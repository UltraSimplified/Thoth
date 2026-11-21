<?php

use App\Models\Theme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The middle step of making Thoth multi-member: the single-user install's data becomes its one account's. That
 * account becomes the administrator; every day, reading, jumper, clarifier, theme and setting is given to it;
 * the free text is encrypted in place; card notes and scans move into the account's user_cards rows; and the
 * scans move from the public folder to the account's private folder. Uses the query builder only, so later
 * changes to the models cannot change what this upgrade does.
 *
 * The previous migration has already refused to run when there is data but not exactly one account.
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
     * The free-text columns encrypted at rest, by table.
     *
     * @var array<string, list<string>>
     */
    private const ENCRYPTED_COLUMNS = [
        'days' => ['event_note', 'outcome_note'],
        'readings' => ['question', 'interpretation_notes'],
        'settings' => ['value'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::table('users')->count() !== 1) {
            return;
        }

        $ownerId = (int) DB::table('users')->value('id');

        $movedScans = DB::transaction(function () use ($ownerId): array {
            DB::table('users')->where('id', $ownerId)->update(['is_admin' => true]);

            foreach (self::PERSONAL_TABLES as $table) {
                DB::table($table)->whereNull('user_id')->update(['user_id' => $ownerId]);
            }

            foreach (self::ENCRYPTED_COLUMNS as $table => $columns) {
                $this->encryptColumns($table, $columns);
            }

            $this->encryptThemeNames($ownerId);

            return $this->moveCardNotesAndScans($ownerId);
        });

        // The public copies go only once the database has committed, so a failed upgrade leaves them in place.
        Storage::disk('public')->delete($movedScans);
    }

    /**
     * Reverse the migrations. Deliberately does nothing: the upgrade encrypts data and moves files, and rolling
     * it back means restoring the copies of the database and scans taken before upgrading.
     */
    public function down(): void
    {
        //
    }

    /**
     * Replace each non-empty value in the columns with its ciphertext, in the format the models' encrypted cast reads.
     *
     * @param  list<string>  $columns
     */
    private function encryptColumns(string $table, array $columns): void
    {
        DB::table($table)->orderBy('id')->chunkById(200, function ($rows) use ($table, $columns): void {
            foreach ($rows as $row) {
                $encrypted = [];

                foreach ($columns as $column) {
                    if ($row->{$column} !== null) {
                        $encrypted[$column] = Crypt::encryptString((string) $row->{$column});
                    }
                }

                if ($encrypted !== []) {
                    DB::table($table)->where('id', $row->id)->update($encrypted);
                }
            }
        });
    }

    /**
     * Encrypt each theme name and store the keyed hash the app finds themes by.
     */
    private function encryptThemeNames(int $ownerId): void
    {
        DB::table('themes')->orderBy('id')->chunkById(200, function ($themes) use ($ownerId): void {
            foreach ($themes as $theme) {
                DB::table('themes')->where('id', $theme->id)->update([
                    'name' => Crypt::encryptString((string) $theme->name),
                    'name_hash' => Theme::nameHash($ownerId, (string) $theme->name),
                ]);
            }
        });
    }

    /**
     * Give the owner a user_cards row for each card with a note or a scan, copying each scan into the owner's
     * private folder under a new token. Returns the public files copied, to delete once the database commits.
     *
     * @return list<string>
     */
    private function moveCardNotesAndScans(int $ownerId): array
    {
        $public = Storage::disk('public');
        $scans = Storage::disk('scans');
        $copied = [];

        foreach (DB::table('cards')->orderBy('id')->get(['id', 'slug', 'personal_note']) as $card) {
            $full = "cards/{$card->slug}.webp";
            $thumbnail = "cards/thumbs/{$card->slug}.webp";
            $hasScan = $public->exists($full);

            if ($card->personal_note === null && ! $hasScan) {
                continue;
            }

            if ($hasScan) {
                $scans->put("{$ownerId}/{$card->slug}.webp", (string) $public->get($full));
                $copied[] = $full;

                if ($public->exists($thumbnail)) {
                    $scans->put("{$ownerId}/thumbs/{$card->slug}.webp", (string) $public->get($thumbnail));
                    $copied[] = $thumbnail;
                }
            }

            DB::table('user_cards')->insert([
                'user_id' => $ownerId,
                'card_id' => $card->id,
                'personal_note' => $card->personal_note === null ? null : Crypt::encryptString((string) $card->personal_note),
                'scan_token' => $hasScan ? (string) Str::ulid() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $copied;
    }
};
