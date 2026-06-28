<?php

namespace App\Http\Requests\WMS;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WarehouseUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $warehouseId = $this->route('warehouses'); // resource param name
        if (!$warehouseId) {
            $warehouseId = $this->route('id') ?? $this->route('warehouse');
        }

        return [
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('wm_warehouse', 'code')->ignore($warehouseId),
            ],
            'description' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'isactive' => 'boolean',
        ];
    }
}