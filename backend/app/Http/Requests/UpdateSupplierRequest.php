<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $changesStatus = $this->has('is_active');
        $changesOtherFields = $this->except(['is_active']) !== [];

        if ($changesStatus && ! $user->hasPermissionTo('suppliers.update-status', 'web')) {
            return false;
        }

        if ($changesOtherFields && ! $user->hasPermissionTo('suppliers.update', 'web')) {
            return false;
        }

        return $changesStatus || $changesOtherFields;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * PATCH performs genuine partial updates; PUT requires core fields.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');

        return [
            'name' => [$isPatch ? 'sometimes' : 'required', 'required', 'string', 'max:150'],
            'contact_person' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
