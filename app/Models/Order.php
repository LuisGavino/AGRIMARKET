<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * "status" is the only field changed after checkout; total and items are never edited.
 */
#[Fillable(['user_id', 'status', 'total'])]
class Order extends Model
{
    use HasFactory;

    /** Allowed status changes. Delivered and cancelled orders are final. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    /** Recorded on the order only; no payment gateway is connected. */
    public const PAYMENT_METHODS = ['cod' => 'Cash on Delivery', 'gcash' => 'GCash'];

    protected function casts(): array
    {
        return ['wants_receipt' => 'boolean', 'stock_deducted' => 'boolean', 'shipping_fee' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    /** @return list<string> */
    public function allowedNextStatuses(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, $this->allowedNextStatuses(), true);
    }
}
