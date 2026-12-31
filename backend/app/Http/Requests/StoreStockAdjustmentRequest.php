<?php

namespace App\Http\Requests;

use App\Enums\StockMovementReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'quantity' => ['required', 'integer', 'not_in:0'],
            'reason' => ['nullable', 'string', Rule::in(StockMovementReason::adjustmentValues())],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => [
                Rule::requiredIf(fn (): bool => $this->input('reason') === StockMovementReason::Other->value),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }
}
