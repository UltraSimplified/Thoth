<?php

use App\Models\Concerns\BelongsToMember;
use App\Models\Day;
use App\Models\Reading;
use App\Models\ReadingCard;
use App\Models\Setting;
use App\Models\Spread;
use App\Models\SpreadCard;
use App\Models\Theme;
use App\Models\UserCard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

arch('personal models are limited to the signed-in member')
    ->expect([Day::class, Reading::class, ReadingCard::class, Theme::class, Setting::class, UserCard::class, Spread::class, SpreadCard::class])
    ->toUseTrait(BelongsToMember::class);

it('limits every table that records an owner to the signed-in member', function () {
    // Laravel's own sessions table records who is signed in; it is not a member's data.
    $frameworkTables = ['sessions'];

    $ownedTables = collect(Schema::getTables())
        ->pluck('name')
        ->reject(fn (string $table): bool => in_array($table, $frameworkTables, true))
        ->filter(fn (string $table): bool => Schema::hasColumn($table, 'user_id'))
        ->values();

    $modelsByTable = collect(File::allFiles(app_path('Models')))
        ->map(fn (SplFileInfo $file): string => 'App\\Models\\'.Str::of($file->getRelativePathname())->replaceLast('.php', '')->replace('/', '\\'))
        ->filter(fn (string $class): bool => is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract())
        ->mapWithKeys(fn (string $class): array => [(new $class)->getTable() => $class]);

    expect($ownedTables)->not->toBeEmpty();

    foreach ($ownedTables as $table) {
        expect($modelsByTable)->toHaveKey($table, message: "The {$table} table has a user_id column but no model.");
        expect(class_uses_recursive($modelsByTable[$table]))
            ->toHaveKey(BelongsToMember::class, message: "{$modelsByTable[$table]} owns rows by user_id but does not use BelongsToMember.");
    }
});
