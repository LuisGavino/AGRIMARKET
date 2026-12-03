<?php

namespace App\Http\Requests\Admin;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('transaction')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Transaction $transaction */
        $transaction = $this->route('transaction');

        return [
            // Only moves that are allowed from the current status are accepted.
            'status' => ['required', 'string', Rule::in($transaction->allowedNextStatuses())],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return ['status.in' => 'That status change is not allowed for this transaction.'];
    }
}
