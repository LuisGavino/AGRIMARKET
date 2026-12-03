<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The payment record of one order. Status is changed only through TransactionService, and
 * records are never deleted: cancelled and failed ones stay as history.
 */
#[Fillable(['transaction_number', 'order_id', 'user_id', 'payment_method', 'payment_reference', 'status', 'subtotal', 'additional_charges', 'total'])]
class Transaction extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'completed', 'failed', 'cancelled'];

    /**
     * Allowed status changes. Completed and cancelled are final. There is no "refunded"
     * status because the application has no refund feature.
     */
    public const TRANSITIONS = [
        'pending' => ['completed', 'failed', 'cancelled'],
        'failed' => ['cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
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

    public function paymentMethodLabel(): string
    {
        return Order::PAYMENT_METHODS[$this->payment_method] ?? '—';
    }
}
