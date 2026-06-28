<?php

namespace App\Http\Requests\WMS;

use Illuminate\Foundation\Http\FormRequest;

class CustomerStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
          
            'cuscode' => 'required|string|max:20|unique:wm_customer,cuscode',
            'cusname' => 'required|string|max:100',
            'leadtime' => 'nullable|integer|min:0|max:255',
            'stockfreshness' => 'nullable|integer|min:0',
            'status' => 'required|in:A,I',
        ];
    }
}
