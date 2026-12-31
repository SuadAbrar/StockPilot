<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Roles that may be assigned through staff management.
     *
     * Administrator access is bootstrapped separately with the
     * stockpilot:assign-administrator artisan command.
     */
    public const ASSIGNABLE_ROLES = ['Pharmacist', 'Storekeeper'];

    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->hasPermissionTo('users.create', 'web')) {
            return false;
        }

        if (! $user->hasPermissionTo('users.assign-roles', 'web')) {
            return false;
        }

        if ($this->has('is_active') && ! $user->hasPermissionTo('users.update-status', 'web')) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'roles' => ['required', 'array', 'min:1', 'max:1'],
            'roles.*' => ['string', Rule::in(self::ASSIGNABLE_ROLES)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
