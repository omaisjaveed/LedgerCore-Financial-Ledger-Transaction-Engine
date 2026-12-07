<?php

namespace App\Http\Requests\Wallets;

use App\Enums\WalletStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWalletStatusRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::enum(WalletStatus::class)],
        ];
    }

    public function status(): WalletStatus
    {
        return WalletStatus::from($this->validated('status'));
    }
}
