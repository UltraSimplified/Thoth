<?php

use App\Models\Card;
use App\Models\Day;
use App\Models\Spread;
use App\Models\Theme;
use App\Models\User;
use App\Services\AppSettings;
use App\Services\MemberDeck;
use Carbon\CarbonImmutable;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(DeckSeeder::class);
    $this->actingAs(User::factory()->create());
});

/**
 * Assert a column holds ciphertext of the given text: not the text itself, and decrypting to it.
 */
function expectEncrypted(string $table, int $id, string $column, string $plain): void
{
    $stored = DB::table($table)->where('id', $id)->value($column);

    expect($stored)->not->toBe($plain)
        ->and($stored)->not->toContain($plain)
        ->and(Crypt::decryptString($stored))->toBe($plain);
}

it('stores event notes, outcomes, questions and interpretations as ciphertext and reads them back exactly', function () {
    $day = Day::factory()->onDate('2026-10-12')->create([
        'event_note' => 'Post arrives late',
        'outcome_note' => 'It came at noon, with a cheque',
    ]);
    $reading = $day->reading()->create([
        'card_id' => Card::where('slug', 'the-tower')->sole()->id,
        'question' => 'What breaks?',
        'interpretation_notes' => "Sudden change.\nAir unchallenged — ✶",
    ]);

    expectEncrypted('days', $day->id, 'event_note', 'Post arrives late');
    expectEncrypted('days', $day->id, 'outcome_note', 'It came at noon, with a cheque');
    expectEncrypted('readings', $reading->id, 'question', 'What breaks?');
    expectEncrypted('readings', $reading->id, 'interpretation_notes', "Sudden change.\nAir unchallenged — ✶");

    $fresh = Day::query()->with('reading')->find($day->id);
    expect($fresh->event_note)->toBe('Post arrives late')
        ->and($fresh->outcome_note)->toBe('It came at noon, with a cheque')
        ->and($fresh->reading->question)->toBe('What breaks?')
        ->and($fresh->reading->interpretation_notes)->toBe("Sudden change.\nAir unchallenged — ✶");
});

it('stores card notes and theme names as ciphertext', function () {
    app(MemberDeck::class)->saveNote(Card::where('slug', 'the-aeon')->sole(), 'Renewal, not an ending.');
    $theme = Theme::findOrCreateByName('Money');

    expectEncrypted('user_cards', DB::table('user_cards')->value('id'), 'personal_note', 'Renewal, not an ending.');
    expectEncrypted('themes', $theme->id, 'name', 'Money');

    expect(app(MemberDeck::class)->note(Card::where('slug', 'the-aeon')->sole()))->toBe('Renewal, not an ending.')
        ->and(Theme::query()->find($theme->id)->name)->toBe('Money');
});

it('stores a spread\'s question, reflection and interpretation as ciphertext and reads them back exactly', function () {
    $interpretation = ['lines' => [['position' => 1, 'meaning' => 'Clearing what no longer holds']], 'summary' => ['text' => 'A weighty day.']];
    $spread = Spread::factory()->create([
        'significator_card_id' => Card::where('slug', 'the-tower')->sole()->id,
        'question' => 'What does today ask of me?',
        'reflection' => "It asked for patience.\nI gave some — ✶",
        'interpretation' => $interpretation,
    ]);

    expectEncrypted('spreads', $spread->id, 'question', 'What does today ask of me?');
    expectEncrypted('spreads', $spread->id, 'reflection', "It asked for patience.\nI gave some — ✶");
    expectEncrypted('spreads', $spread->id, 'interpretation', json_encode($interpretation));

    $fresh = Spread::query()->find($spread->id);
    expect($fresh->question)->toBe('What does today ask of me?')
        ->and($fresh->reflection)->toBe("It asked for patience.\nI gave some — ✶")
        ->and($fresh->interpretation)->toBe($interpretation);
});

it('stores the date of birth as ciphertext', function () {
    app(AppSettings::class)->setBirthDate(CarbonImmutable::parse('1970-10-28'));

    $row = DB::table('settings')->where('key', AppSettings::BIRTH_DATE)->first();

    expect($row->value)->not->toContain('1970')
        ->and(Crypt::decryptString($row->value))->toBe('1970-10-28')
        ->and(app(AppSettings::class)->birthDate()->toDateString())->toBe('1970-10-28');
});

it('leaves empty notes empty rather than encrypting nothing', function () {
    $day = Day::factory()->onDate('2026-10-12')->create(['event_note' => 'Only this', 'outcome_note' => null]);

    expect(DB::table('days')->where('id', $day->id)->value('outcome_note'))->toBeNull();
});
