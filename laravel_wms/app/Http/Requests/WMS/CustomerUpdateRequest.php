<?php

namespace App\Http\Requests\WMS;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customerId = $this->route('customer') ?? $this->route('customers') ?? $this->route('id');

        return [
            'warehouse_id' => 'required|exists:wm_warehouse,id',
            'cuscode' => [
                'required', 'string', 'max:20',
                Rule::unique('wm_customer', 'cuscode')->ignore($customerId),
            ],
            'cusname' => 'required|string|max:100',
            'leadtime' => 'nullable|integer|min:0|max:255',
            'stockfreshness' => 'nullable|integer|min:0',
            'status' => 'required|in:A,I',
        ];
    }
}