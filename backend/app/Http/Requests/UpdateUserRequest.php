<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $changesProfile = $this->hasAny(['name', 'email', 'password']);
        $changesRoles = $this->has('roles');
        $changesStatus = $this->has('is_active');

        if ($changesProfile && ! $user->hasPermissionTo('users.update', 'web')) {
            return false;
        }

        if ($changesRoles && ! $user->hasPermissionTo('users.assign-roles', 'web')) {
            return false;
        }

        if ($changesStatus && ! $user->hasPermissionTo('users.update-status', 'web')) {
            return false;
        }

        return $changesProfile || $changesRoles || $changesStatus;
    }

    /**
     * PATCH performs genuine partial updates; PUT requires core fields.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH');

        return [
            'name' => [$isPatch ? 'sometimes' : 'required', 'string', 'max:150'],
            'email' => [
                $isPatch ? 'sometimes' : 'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => ['sometimes', 'nullable', 'string', Password::min(8), 'confirmed'],
            'roles' => [$isPatch ? 'sometimes' : 'required', 'array', 'min:1', 'max:1'],
            'roles.*' => ['string', Rule::in(StoreUserRequest::ASSIGNABLE_ROLES)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Keep administrators from locking themselves out of their own account.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $actor = $this->user();
                $target = $this->route('user');

                if (! $actor instanceof User || ! $target instanceof User || ! $actor->is($target)) {
                    return;
                }

                if ($this->has('is_active') && ! $this->boolean('is_active')) {
                    $validator->errors()->add('is_active', 'You cannot deactivate your own account.');
                }

                if ($this->has('roles')) {
                    $validator->errors()->add('roles', 'You cannot change your own role.');
                }
            },
        ];
    }
}
