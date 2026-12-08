<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_CUSTOMER = 'customer';

    /** Mirrors the database default so new models know their role straight away. */
    protected $attributes = ['role' => self::ROLE_CUSTOMER];

    /**
     * Whether this user is an administrator (the "role" column is not mass assignable).
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Route name of the page this user lands on after signing in. */
    public function homeRoute(): string
    {
        return $this->isAdmin() ? 'admin.dashboard' : 'home';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'seller_id');
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function unreadMessagesCount(): int
    {
        return Message::where('recipient_id', $this->id)->whereNull('read_at')->count();
    }

    /**
     * Who this user may start or continue a conversation with: someone selling an active
     * listing, the other side of an order, or anyone they have already exchanged messages with.
     * This stops people from walking through user ids to find or spam other accounts.
     */
    public function canMessage(User $other): bool
    {
        if ($this->is($other)) {
            return false;
        }

        $boughtFrom = fn (User $buyer, User $seller) => $buyer->orders()
            ->whereHas('items.listing', fn ($q) => $q->where('seller_id', $seller->id))
            ->exists();

        return $other->listings()->where('status', 'active')->exists()
            || Message::query()->between($this, $other)->exists()
            || $boughtFrom($this, $other)
            || $boughtFrom($other, $this);
    }

    /** Uploaded picture, or the design's default avatar. */
    public function avatarUrl(string $default = 'images/avatar-user.jpg'): string
    {
        return $this->avatar_path
            ? Storage::disk('public')->url($this->avatar_path)
            : asset($default);
    }

    /** Emails are stored in lower case so duplicates cannot differ only by case. */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : Str::lower($value));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birthday' => 'date',
            'password' => 'hashed',
        ];
    }
}
