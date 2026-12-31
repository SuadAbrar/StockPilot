<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * List paginated staff accounts with optional search, role, is_active, and per_page filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');
        $isActive = $this->parseBooleanFilter($request->query('is_active'));
        $requestedPerPage = $request->integer('per_page', 15);
        $perPage = $requestedPerPage > 0 ? min($requestedPerPage, 100) : 15;
        $knownRoles = [...StoreUserRequest::ASSIGNABLE_ROLES, 'Administrator'];

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = "%{$search}%";

                $query->where(function (Builder $nested) use ($pattern): void {
                    $nested->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern);
                });
            })
            ->when(
                is_string($role) && in_array($role, $knownRoles, true),
                fn (Builder $query) => $query->whereHas(
                    'roles',
                    fn (Builder $roleQuery) => $roleQuery
                        ->where('name', $role)
                        ->where('guard_name', 'web'),
                ),
            )
            ->when($isActive !== null, fn (Builder $query) => $query->where('is_active', $isActive))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Create a staff account and assign its single operational role.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $user->syncRoles($validated['roles']);

            return $user;
        });

        return (new UserResource($user->load('roles')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display a single staff account.
     */
    public function show(User $user): UserResource
    {
        return new UserResource($user->load('roles'));
    }

    /**
     * Update a staff account's profile, role, status, or password.
     */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        abort_if(
            $user->hasRole('Administrator'),
            Response::HTTP_FORBIDDEN,
            'Administrator accounts are managed separately and cannot be changed here.',
        );

        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $attributes = Arr::only($validated, ['name', 'email', 'is_active']);

            if (isset($validated['password'])) {
                $attributes['password'] = $validated['password'];
            }

            if ($attributes !== []) {
                $user->update($attributes);
            }

            if (array_key_exists('roles', $validated)) {
                $user->syncRoles($validated['roles']);
            }
        });

        return new UserResource($user->refresh()->load('roles'));
    }

    private function parseBooleanFilter(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }
}
