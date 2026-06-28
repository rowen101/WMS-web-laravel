<?php

namespace App\Http\Requests\WMS;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrinterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Get the printer ID from route parameter (for update) or null (for create)
        $printerId = $this->route('printer') ?? ($this->route('id') ?? null);

        return [
            'printer_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('core_printer')->ignore($printerId)
            ],
            'isactive' => 'required|boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'printer_name.required' => 'Printer name is required.',
            'printer_name.unique' => 'This printer name already exists. Please use a different name.'
        ];
    }
}
