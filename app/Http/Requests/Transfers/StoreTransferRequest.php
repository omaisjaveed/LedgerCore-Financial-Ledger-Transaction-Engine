<?php

namespace App\Http\Requests\Transfers;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from_wallet_id' => ['required', 'integer', 'min:1', 'exists:wallets,id'],
            'to_wallet_id' => ['required', 'integer', 'min:1', 'different:from_wallet_id', 'exists:wallets,id'],
            'amount_minor' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:64', 'unique:ledger_transactions,reference'],
        ];
    }
}
