<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['requester_id', 'addressee_id', 'status'])]
class Friendship extends Model
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function addressee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'addressee_id');
    }

    /** Pertemanan antara dua user, siapa pun yang mengirim request. */
    public static function between(int $a, int $b): ?self
    {
        return self::query()
            ->where(fn (Builder $q) => $q->where('requester_id', $a)->where('addressee_id', $b))
            ->orWhere(fn (Builder $q) => $q->where('requester_id', $b)->where('addressee_id', $a))
            ->first();
    }
}
