<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sender_id', 'recipient_id', 'listing_id', 'body'])]
class Message extends Model
{
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** Every message between two users, in either direction. */
    public function scopeBetween(Builder $query, User $a, User $b): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where(['sender_id' => $a->id, 'recipient_id' => $b->id])
            ->orWhere(fn (Builder $r) => $r->where(['sender_id' => $b->id, 'recipient_id' => $a->id])));
    }
}
