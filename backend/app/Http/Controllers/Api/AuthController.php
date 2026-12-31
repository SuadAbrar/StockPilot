<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\AuthenticatedUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): AuthenticatedUserResource|JsonResponse
    {
        $guard = Auth::guard('web');

        if (! $guard->attempt($request->safe()->only(['email', 'password']))) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $user = $guard->user();

        if (! $user instanceof User || ! $user->is_active) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Your account is inactive.',
            ], Response::HTTP_FORBIDDEN);
        }

        $request->session()->regenerate();

        return new AuthenticatedUserResource($user);
    }

    public function user(Request $request): AuthenticatedUserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new AuthenticatedUserResource($user);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
