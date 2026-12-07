<?php

namespace App\Http\Requests\Wallets;

use App\Enums\CurrencyCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWalletRequest extends FormRequest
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
            'currency' => ['required', 'string', Rule::enum(CurrencyCode::class)],
        ];
    }

    public function currency(): CurrencyCode
    {
        return CurrencyCode::from($this->validated('currency'));
    }
}
