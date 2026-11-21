<?php

namespace App\Models\Concerns;

use App\Models\Scopes\MemberScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For models whose rows belong to one member: every query is limited to the signed-in member (see
 * MemberScope), and a new row belongs to that member unless it is given an owner.
 */
trait BelongsToMember
{
    public static function bootBelongsToMember(): void
    {
        static::addGlobalScope(new MemberScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('user_id') === null) {
                $model->setAttribute('user_id', MemberScope::currentMemberId($model));
            }
        });
    }

    /**
     * The member this record belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
