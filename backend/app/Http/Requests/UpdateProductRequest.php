<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $changesStatus = $this->has('is_active');
        $changesOtherFields = $this->except(['is_active']) !== [];

        if ($changesStatus && ! $user->hasPermissionTo('products.update-status', 'web')) {
            return false;
        }

        if ($changesOtherFields && ! $user->hasPermissionTo('products.update', 'web')) {
            return false;
        }

        return $changesStatus || $changesOtherFields;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * PATCH performs genuine partial updates; PUT requires core fields.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');
        $presence = $isPatch ? 'sometimes' : 'required';
        $product = $this->route('product');

        return [
            'category_id' => [$presence, 'required', 'integer', 'exists:categories,id'],
            'sku' => [$presence, 'required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product)],
            'name' => [$presence, 'required', 'string', 'max:150'],
            'generic_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'unit' => [$presence, 'required', 'string', 'max:30'],
            'selling_price' => [$presence, 'required', 'numeric', 'gt:0', 'max:99999999.99'],
            'reorder_level' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
