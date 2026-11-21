<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Limits every query on a personal table to the signed-in member. With no member it fails rather than
 * returning everyone's records, so a forgotten limit shows up as an error instead of a leak. Code that
 * genuinely spans members removes the scope explicitly with withoutGlobalScope(MemberScope::class).
 *
 * @implements Scope<Model>
 */
class MemberScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @throws LogicException when no member is signed in or selected
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('user_id'), self::currentMemberId($model));
    }

    /**
     * The signed-in or selected member's id.
     *
     * @throws LogicException when there is none
     */
    public static function currentMemberId(Model $model): int
    {
        $memberId = self::selectedMemberId();

        if ($memberId === null) {
            throw new LogicException(sprintf(
                'No member is selected, so %s records cannot be used. Sign a member in (Auth::setUser) first, '
                .'or remove %s explicitly in code that spans members.',
                class_basename($model),
                self::class,
            ));
        }

        return $memberId;
    }

    /**
     * The signed-in or selected member's id, or null when there is none.
     */
    public static function selectedMemberId(): ?int
    {
        $member = Auth::user();

        return $member instanceof User ? $member->id : null;
    }
}
