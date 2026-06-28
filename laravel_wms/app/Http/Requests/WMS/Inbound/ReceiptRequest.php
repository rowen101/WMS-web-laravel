<?php

namespace App\Http\Requests\WMS\Inbound;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // You can modify this based on your authorization logic
        // For now, returning true as it was false in original
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $method = $this->method();

        // Common rules for both store and update
        $commonRules = [
            'warehouse_id' => 'required|integer|exists:wm_warehouse,id',
            'supplier_id' => 'required|integer|exists:wm_supplier,id',
            'receiptdate' => 'required|date',
            'receipttype' => 'required|string|max:50',
            'referenceno' => 'nullable|string|max:100',
            'documentno' => 'nullable|string|max:100',
            'documentdate' => 'nullable|date',
            'deliveryno' => 'nullable|string|max:100',
            'trucker' => 'nullable|string|max:100',
            'plateno' => 'nullable|string|max:50',
            'cvno' => 'nullable|string|max:50',
            'driver' => 'nullable|string|max:100',
            'arrivaldate' => 'nullable|date',
            'unloadingstart' => 'nullable|date',
            'unloadingfinish' => 'nullable|date',
            'remarks' => 'nullable|string',
            'status' => 'required|string|size:1',
            'Details' => 'array',
            'Details.*.itemmaster_id' => 'required|integer|exists:wm_itemmaster,id',
            'Details.*.qtyreceived' => 'required|numeric|min:0',
            'Details.*.qtyuom' => 'required|string|max:20',
            'Details.*.qtyconfirmed' => 'required|numeric|min:0',
            'Details.*.description' => 'nullable|string',
        ];

        // Store-specific rules
        if ($method === 'POST') {
            return array_merge($commonRules, [
                'createdby' => 'required|string|max:100',
                'poheader_id' => 'nullable|integer',
            ]);
        }

        // Update-specific rules (PUT/PATCH)
        if ($method === 'PUT' || $method === 'PATCH') {
            return array_merge($commonRules, [
                'modifiedby' => 'required|string|max:100',
                'Details.*.id' => 'nullable|integer|exists:wm_receiptdetail,id',
                'Details.*.podetail_id' => 'nullable|integer|exists:wm_podetail,id',
                'Details.*.total_unitweight' => 'nullable|numeric|min:0',
            ]);
        }

        return $commonRules;
    }

    /**
     * Get custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'warehouse_id.required' => 'Warehouse is required',
            'warehouse_id.exists' => 'Selected warehouse does not exist',
            'supplier_id.required' => 'Supplier is required',
            'supplier_id.exists' => 'Selected supplier does not exist',
            'receiptdate.required' => 'Receipt date is required',
            'receiptdate.date' => 'Receipt date must be a valid date',
            'receipttype.required' => 'Receipt type is required',
            'status.required' => 'Status is required',
            'status.size' => 'Status must be exactly 1 character',
            'createdby.required' => 'Created by is required',
            'modifiedby.required' => 'Modified by is required',
            'Details.required' => 'At least one receipt detail is required',
            'Details.array' => 'Receipt details must be an array',
            'Details.*.itemmaster_id.required' => 'Item is required for each receipt detail',
            'Details.*.itemmaster_id.exists' => 'Selected item does not exist',
            'Details.*.qtyreceived.required' => 'Received quantity is required',
            'Details.*.qtyreceived.numeric' => 'Received quantity must be a number',
            'Details.*.qtyreceived.min' => 'Received quantity must be at least 0',
            'Details.*.qtyuom.required' => 'UOM is required for each receipt detail',
            'Details.*.qtyconfirmed.required' => 'Confirmed quantity is required',
            'Details.*.qtyconfirmed.numeric' => 'Confirmed quantity must be a number',
            'Details.*.qtyconfirmed.min' => 'Confirmed quantity must be at least 0',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // If status is not set, provide a default
        if ($this->method() === 'POST' && !$this->has('status')) {
            $this->merge([
                'status' => 'O', // Default status
            ]);
        }

        // Set createdby from authenticated user if not provided
        if ($this->method() === 'POST' && !$this->has('createdby') && auth()->check()) {
            $this->merge([
                'createdby' => auth()->user()->name ?? auth()->user()->email,
            ]);
        }

        // Set modifiedby from authenticated user if not provided
        if (($this->method() === 'PUT' || $this->method() === 'PATCH') && !$this->has('modifiedby') && auth()->check()) {
            $this->merge([
                'modifiedby' => auth()->user()->name ?? auth()->user()->email,
            ]);
        }
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'warehouse_id' => 'warehouse',
            'supplier_id' => 'supplier',
            'receiptdate' => 'receipt date',
            'receipttype' => 'receipt type',
            'referenceno' => 'reference number',
            'documentno' => 'document number',
            'documentdate' => 'document date',
            'deliveryno' => 'delivery number',
            'trucker' => 'trucker',
            'plateno' => 'plate number',
            'cvno' => 'CV number',
            'driver' => 'driver',
            'arrivaldate' => 'arrival date',
            'unloadingstart' => 'unloading start time',
            'unloadingfinish' => 'unloading finish time',
            'remarks' => 'remarks',
            'status' => 'status',
            'createdby' => 'created by',
            'modifiedby' => 'modified by',
            'Details.*.itemmaster_id' => 'item',
            'Details.*.qtyreceived' => 'received quantity',
            'Details.*.qtyuom' => 'UOM',
            'Details.*.qtyconfirmed' => 'confirmed quantity',
        ];
    }
}
