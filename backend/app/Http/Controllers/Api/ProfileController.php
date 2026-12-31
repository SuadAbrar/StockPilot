<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\AuthenticatedUserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfileController extends Controller
{
    /**
     * Return the signed-in user's profile with effective role and permissions.
     */
    public function show(Request $request): AuthenticatedUserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new AuthenticatedUserResource($user);
    }

    /**
     * Update the signed-in user's own name and email address.
     */
    public function update(UpdateProfileRequest $request): AuthenticatedUserResource
    {
        /** @var User $user */
        $user = $request->user();

        $user->update($request->validated());

        return new AuthenticatedUserResource($user->refresh());
    }

    /**
     * Change the signed-in user's password after confirming the current one.
     */
    public function changePassword(ChangePasswordRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
        ]);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->noContent();
    }
}
