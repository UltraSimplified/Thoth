<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\Reading;
use App\Models\ReadingCard;
use App\Models\Setting;
use App\Models\Spread;
use App\Models\Theme;
use App\Models\User;
use App\Models\UserCard;
use App\ReadingCardKind;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Everything one member can own: a day on 12 October with a reading, a jumper and a clarifier, a theme on it,
 * a setting, a card note, a scan of The Aeon, and a Celtic Cross laid on it.
 */
function memberWithEverything(User $member): void
{
    $card = fn (string $slug): Card => Card::where('slug', $slug)->sole();

    $day = Day::factory()->for($member)->onDate('2026-10-12')->create(['event_note' => "{$member->name}'s day"]);
    $reading = Reading::factory()->for($day)->for($card('the-aeon'))->create();
    ReadingCard::factory()->for($reading)->for($card('the-moon'))->create(['kind' => ReadingCardKind::Jumper]);
    ReadingCard::factory()->for($reading)->for($card('the-sun'))->create(['kind' => ReadingCardKind::Clarifier]);
    $day->themes()->attach(Theme::factory()->for($member)->create(['name' => 'money']));
    Setting::factory()->for($member)->create(['key' => 'birth_date', 'value' => '1970-10-28']);
    UserCard::factory()->for($member)->for($card('the-aeon'))->scanned()->create();
    Spread::factory()->for($member)->complete()->create(['significator_card_id' => $card('the-aeon')->id]);
    Storage::disk('scans')->put("{$member->id}/the-aeon.webp", 'scan');
    Storage::disk('scans')->put("{$member->id}/thumbs/the-aeon.webp", 'thumbnail');
}

/**
 * How many rows each personal table holds for a member, read across members.
 *
 * @return array<string, int>
 */
function rowsOwnedBy(User $member): array
{
    $counts = [];

    foreach (['days', 'readings', 'reading_cards', 'themes', 'settings', 'user_cards', 'spreads', 'spread_cards'] as $table) {
        $counts[$table] = DB::table($table)->where('user_id', $member->id)->count();
    }

    $counts['day_theme'] = DB::table('day_theme')
        ->whereIn('day_id', DB::table('days')->where('user_id', $member->id)->pluck('id'))
        ->count();

    return $counts;
}

it('removes everything a deleted member owned and nothing anyone else did', function () {
    $this->seed(DeckSeeder::class);
    Storage::fake('scans');
    $alice = User::factory()->create(['name' => 'Alice']);
    $bob = User::factory()->create(['name' => 'Bob']);
    memberWithEverything($alice);
    memberWithEverything($bob);
    $everything = ['days' => 1, 'readings' => 1, 'reading_cards' => 2, 'themes' => 1, 'settings' => 1, 'user_cards' => 1, 'spreads' => 1, 'spread_cards' => 10, 'day_theme' => 1];

    expect(rowsOwnedBy($bob))->toBe($everything);
    $bobsDayId = DB::table('days')->where('user_id', $bob->id)->value('id');

    $bob->delete();

    expect(rowsOwnedBy($bob))->toBe(array_map(fn (): int => 0, $everything))
        ->and(DB::table('day_theme')->where('day_id', $bobsDayId)->count())->toBe(0)
        ->and(Storage::disk('scans')->allFiles((string) $bob->id))->toBe([])
        ->and(rowsOwnedBy($alice))->toBe($everything)
        ->and(Storage::disk('scans')->allFiles((string) $alice->id))->toHaveCount(2)
        ->and(Card::count())->toBe(78);
});
